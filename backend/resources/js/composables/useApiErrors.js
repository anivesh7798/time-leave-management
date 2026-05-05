import { ref } from 'vue'

export function useApiErrors() {
  const fieldErrors = ref({})
  const formError = ref('')

  const reset = () => {
    fieldErrors.value = {}
    formError.value = ''
  }

  const apply = (error) => {
    reset()
    const res = error?.response
    if (res?.status === 422 && res.data?.errors) {
      fieldErrors.value = res.data.errors
      formError.value = res.data.message ?? 'Validation failed.'
    } else {
      formError.value = res?.data?.message ?? 'Something went wrong.'
    }
  }

  return { fieldErrors, formError, reset, apply }
}
