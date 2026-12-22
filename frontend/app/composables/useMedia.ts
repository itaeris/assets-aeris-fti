import type { MediaImage } from '~/types/media'

export function useMedia() {
  const config = useRuntimeConfig()

  function mediaUrl(path: string) {
    return `${config.public.apiBase}${path}`
  }

  async function loadImage(path: string) {
    const blob = await apiFetch<Blob>(mediaUrl(path), { responseType: 'blob' })
    return URL.createObjectURL(blob)
  }

  async function uploadImages(kind: 'assets' | 'parts', id: number, files: File[]) {
    if (!files.length) return
    const body = new FormData()
    files.forEach(file => body.append('images[]', file))
    await apiFetch(`${config.public.apiBase}/${kind}/${id}/images`, {
      method: 'POST',
      body
    })
  }

  async function deleteImage(kind: 'assets' | 'parts', id: number, imageId: number) {
    await apiFetch(`${config.public.apiBase}/${kind}/${id}/images/${imageId}`, {
      method: 'DELETE'
    })
  }

  async function renameImage(kind: 'assets' | 'parts', id: number, imageId: number, name: string) {
    return apiFetch<{ images?: MediaImage[], data?: { images?: MediaImage[] } }>(`${config.public.apiBase}/${kind}/${id}/images/${imageId}`, {
      method: 'PUT',
      body: { name }
    })
  }

  async function syncImages(kind: 'assets' | 'parts', id: number, files: File[], removed: MediaImage[] = []) {
    for (const image of removed) {
      await deleteImage(kind, id, image.id)
    }
    await uploadImages(kind, id, files)
  }

  return { mediaUrl, loadImage, uploadImages, deleteImage, renameImage, syncImages }
}
