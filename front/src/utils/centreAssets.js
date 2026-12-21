import http from '../api/http'

export const CENTRE_ASSET_KEYS = Object.freeze({
  appLogo: 'app_logo',
  certificateInstallationLogo: 'certificate_installation_logo',
  certificateVpLogo: 'certificate_vp_logo',
  semacLogo: 'semac_logo',
  loginBackground: 'login_background',
})

export function centreAssetUrl(assetKey) {
  const baseUrl = String(http.defaults.baseURL || '').replace(/\/+$/, '')
  const key = encodeURIComponent(String(assetKey || ''))
  return `${baseUrl}/centre-assets/${key}/file`
}
