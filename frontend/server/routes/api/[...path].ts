export default defineEventHandler((event) => {
  const config = useRuntimeConfig()
  const proxyBase = String(config.apiProxy || 'http://127.0.0.1:8000').replace(/\/$/, '')

  return proxyRequest(event, `${proxyBase}${event.path}`, {
    fetchOptions: {
      redirect: 'manual'
    }
  })
})
