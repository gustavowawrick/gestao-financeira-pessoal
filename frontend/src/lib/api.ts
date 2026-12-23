import axios from 'axios'

export const api = axios.create({
  withCredentials: true,
  withXSRFToken: true,
  headers: { Accept: 'application/json' },
  timeout: 15000,
})

export function failure(error: unknown) {
  if (axios.isAxiosError(error)) {
    if (error.response && error.response.status >= 500) return 'Erro no servidor. Tente novamente em instantes.'
    switch (error.response?.status) {
      case 401: return 'Entre novamente para continuar.'
      case 419: return 'Sessão expirada. Tente novamente.'
      case 429: return 'Muitas tentativas. Aguarde um minuto e tente novamente.'
      case 422: return 'Confira os campos indicados.'
    }
  }
  return 'Não foi possível confirmar a operação. Confira sua conexão e os dados antes de tentar novamente.'
}
