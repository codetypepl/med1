export const setupGlobalErrorHandler = (app) => {
  app.config.errorHandler = (err, vm, info) => {
    
    if (window.App?.env === 'production') {
    }
  }
}

export default { setupGlobalErrorHandler }