import QRCode from 'qrcode'
import { trimmedBrandLogo } from '~/utils/companyBrand'
import {
  ImageEncoder,
  LabelType,
  NiimbotBluetoothClient,
  NiimbotSerialClient,
  PageColorType,
  type NiimbotAbstractClient
} from '@mmote/niimbluelib'
import { barcodeBits } from '~/utils/barcode'

const LABEL_WIDTH = 800
const LABEL_HEIGHT = 480
const PRINT_WIDTH = 384
const PRINT_HEIGHT = 240

let printer: NiimbotAbstractClient | null = null

export function labelQrPayload(code: string) {
  return `${window.location.origin}/q/${encodeURIComponent(code)}`
}

export async function qrPng(payload: string) {
  return QRCode.toDataURL(payload, {
    margin: 1,
    width: 280,
    errorCorrectionLevel: 'M',
    color: { dark: '#111111', light: '#ffffff' }
  })
}

function loadImage(src: string) {
  return new Promise<HTMLImageElement>((resolve, reject) => {
    const image = new Image()
    image.onload = () => resolve(image)
    image.onerror = () => reject(new Error('Gagal memuat gambar label'))
    image.src = src
  })
}

function drawThermalLogo(ctx: CanvasRenderingContext2D, logo: HTMLImageElement, x: number, y: number, width: number, height: number) {
  const stamp = document.createElement('canvas')
  stamp.width = width
  stamp.height = height
  const stampCtx = stamp.getContext('2d')
  if (!stampCtx) return

  stampCtx.imageSmoothingEnabled = true
  const scale = Math.min(width / logo.naturalWidth, height / logo.naturalHeight)
  const drawWidth = logo.naturalWidth * scale
  const drawHeight = logo.naturalHeight * scale
  stampCtx.drawImage(logo, (width - drawWidth) / 2, (height - drawHeight) / 2, drawWidth, drawHeight)
  const pixels = stampCtx.getImageData(0, 0, width, height)
  for (let i = 0; i < pixels.data.length; i += 4) {
    if ((pixels.data[i + 3] ?? 0) > 40) {
      pixels.data[i] = 17
      pixels.data[i + 1] = 17
      pixels.data[i + 2] = 17
      pixels.data[i + 3] = 255
    } else {
      pixels.data[i + 3] = 0
    }
  }
  stampCtx.putImageData(pixels, 0, 0)
  ctx.drawImage(stamp, x, y)
}

async function renderLabelCanvas(options: { qr: string, code: string, company?: string | null }) {
  const canvas = document.createElement('canvas')
  canvas.width = LABEL_WIDTH
  canvas.height = LABEL_HEIGHT
  const ctx = canvas.getContext('2d')
  if (!ctx) throw new Error('Gagal menyiapkan label')

  ctx.fillStyle = '#ffffff'
  ctx.fillRect(0, 0, LABEL_WIDTH, LABEL_HEIGHT)
  ctx.imageSmoothingEnabled = false

  const qr = await loadImage(options.qr)
  ctx.drawImage(qr, 28, 28, 240, 240)

  try {
    const logo = await loadImage(await trimmedBrandLogo(options.company))
    drawThermalLogo(ctx, logo, 340, 70, 400, 160)
  } catch {
    // Logo gagal dimuat, label tetap dicetak tanpa merek.
  }

  ctx.fillStyle = '#1e3a5f'
  ctx.font = '800 34px Arial, sans-serif'
  ctx.textAlign = 'center'
  ctx.fillText('ASSET OF', 540, 62)

  const bits = barcodeBits(options.code)
  const quiet = 16
  const barcodeWidth = LABEL_WIDTH - 56
  const moduleWidth = barcodeWidth / (bits.length + quiet * 2)
  const barcodeTop = 292
  const barcodeHeight = 96
  ctx.fillStyle = '#111111'
  let x = 28 + quiet * moduleWidth
  for (const bit of bits) {
    if (bit === '1') ctx.fillRect(Math.round(x), barcodeTop, Math.max(1, Math.round(moduleWidth)), barcodeHeight)
    x += moduleWidth
  }

  ctx.fillStyle = '#111111'
  ctx.font = '800 28px ui-monospace, monospace'
  ctx.fillText(options.code, LABEL_WIDTH / 2, 448)

  const printCanvas = document.createElement('canvas')
  printCanvas.width = PRINT_WIDTH
  printCanvas.height = PRINT_HEIGHT
  const printCtx = printCanvas.getContext('2d')
  if (!printCtx) throw new Error('Gagal menyiapkan label')

  printCtx.fillStyle = '#ffffff'
  printCtx.fillRect(0, 0, PRINT_WIDTH, PRINT_HEIGHT)
  printCtx.imageSmoothingEnabled = false
  printCtx.drawImage(canvas, 0, 0, PRINT_WIDTH, PRINT_HEIGHT)
  return printCanvas
}

async function connectPrinter() {
  if (printer?.isConnected()) return printer

  if (NiimbotBluetoothClient.isAvailable()) {
    const bluetooth = new NiimbotBluetoothClient()
    bluetooth.setPacketInterval(4)
    await bluetooth.connect()
    printer = bluetooth
    return bluetooth
  }

  if (NiimbotSerialClient.isAvailable()) {
    const serial = new NiimbotSerialClient()
    await serial.connect()
    printer = serial
    return serial
  }

  throw new Error('Pakai Chrome atau Edge untuk mencetak langsung ke NIIMBOT B1.')
}

export async function printNiimbotLabel(options: { qr: string, code: string, company?: string | null }) {
  const client = await connectPrinter()
  const canvas = await renderLabelCanvas(options)
  const encoded = ImageEncoder.encodeCanvas(canvas, PageColorType.SingleColor, 'top')
  const task = client.protocol.newPrintTask(client.getPrintTaskType() ?? 'B1', {
    totalPages: 1,
    density: 3,
    labelType: LabelType.WithGaps,
    statusPollIntervalMs: 100,
    statusTimeoutMs: 8000
  })

  try {
    await task.printInit()
    await task.printPage(encoded, 1)
    await task.waitForPageFinished()
    await task.waitForFinished()
  } finally {
    await task.printEnd()
  }
}
