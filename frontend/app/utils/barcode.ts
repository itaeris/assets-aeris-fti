const CODE39: Record<string, string> = {
  '0': 'nnnwwnwnn',
  '1': 'wnnwnnnnw',
  '2': 'nnwwnnnnw',
  '3': 'wnwwnnnnn',
  '4': 'nnnwwnnnw',
  '5': 'wnnwwnnnn',
  '6': 'nnwwwnnnn',
  '7': 'nnnwnnwnw',
  '8': 'wnnwnnwnn',
  '9': 'nnwwnnwnn',
  A: 'wnnnnwnnw',
  B: 'nnwnnwnnw',
  C: 'wnwnnwnnn',
  D: 'nnnnwwnnw',
  E: 'wnnnwwnnn',
  F: 'nnwnwwnnn',
  G: 'nnnnnwwnw',
  H: 'wnnnnwwnn',
  I: 'nnwnnwwnn',
  J: 'nnnnwwwnn',
  K: 'wnnnnnnww',
  L: 'nnwnnnnww',
  M: 'wnwnnnnwn',
  N: 'nnnnwnnww',
  O: 'wnnnwnnwn',
  P: 'nnwnwnnwn',
  Q: 'nnnnnnwww',
  R: 'wnnnnnwwn',
  S: 'nnwnnnwwn',
  T: 'nnnnwnwwn',
  U: 'wwnnnnnnw',
  V: 'nwwnnnnnw',
  W: 'wwwnnnnnn',
  X: 'nwnnwnnnw',
  Y: 'wwnnwnnnn',
  Z: 'nwwnwnnnn',
  '-': 'nwnnnnwnw',
  '.': 'wwnnnnwnn',
  ' ': 'nwwnnnwnn',
  '*': 'nwnnwnwnn'
}

export function barcodeSvg(value: string) {
  const text = `*${value.toUpperCase().replace(/[^0-9A-Z.\- ]/g, '-')}*`
  const narrow = 2
  const wide = 5
  let x = 0
  let bars = ''

  for (const char of text) {
    const pattern = CODE39[char] ?? CODE39['-']
    for (let i = 0; i < pattern.length; i++) {
      const width = pattern[i] === 'w' ? wide : narrow
      if (i % 2 === 0) bars += `<rect x="${x}" y="0" width="${width}" height="64"/>`
      x += width
    }
    x += narrow
  }

  return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${x} 64" width="100%" height="64" preserveAspectRatio="none" shape-rendering="crispEdges"><g fill="#171717">${bars}</g></svg>`
}
