/**
 * 前端日志工具
 * 用于记录前端操作日志和错误
 */

const LOG_LEVELS = {
  DEBUG: 0,
  INFO: 1,
  WARN: 2,
  ERROR: 3
}

class FrontendLogger {
  constructor() {
    this.minLevel = LOG_LEVELS.DEBUG
    this.logs = []
    this.maxLogs = 1000
    this.enableConsole = true
    this.enableStorage = true
  }

  /**
   * 设置最小日志级别
   */
  setMinLevel(level) {
    if (LOG_LEVELS[level] !== undefined) {
      this.minLevel = LOG_LEVELS[level]
    }
  }

  /**
   * 启用/禁用控制台输出
   */
  setConsoleEnabled(enabled) {
    this.enableConsole = enabled
  }

  /**
   * 启用/禁用本地存储
   */
  setStorageEnabled(enabled) {
    this.enableStorage = enabled
  }

  /**
   * 记录日志
   */
  log(level, message, context = {}) {
    if (LOG_LEVELS[level] < this.minLevel) {
      return
    }

    const entry = {
      timestamp: new Date().toISOString(),
      level,
      message,
      context,
      url: window.location.href,
      userAgent: navigator.userAgent
    }

    // 添加到内存日志
    this.logs.push(entry)
    if (this.logs.length > this.maxLogs) {
      this.logs.shift()
    }

    // 控制台输出
    if (this.enableConsole) {
      const consoleMethod = level === 'ERROR' ? 'error' : 
                           level === 'WARN' ? 'warn' : 
                           level === 'DEBUG' ? 'debug' : 'log'
      const style = level === 'ERROR' ? 'color: #F56C6C' :
                   level === 'WARN' ? 'color: #E6A23C' :
                   level === 'DEBUG' ? 'color: #909399' : 'color: #409EFF'
      console[consoleMethod](`%c[${level}] ${message}`, style, context)
    }

    // 本地存储
    if (this.enableStorage) {
      this.saveToStorage(entry)
    }

    return entry
  }

  debug(message, context = {}) {
    return this.log('DEBUG', message, context)
  }

  info(message, context = {}) {
    return this.log('INFO', message, context)
  }

  warn(message, context = {}) {
    return this.log('WARN', message, context)
  }

  error(message, context = {}) {
    return this.log('ERROR', message, context)
  }

  /**
   * 记录API请求
   */
  apiRequest(method, url, params = {}) {
    return this.debug(`API Request: ${method} ${url}`, { params })
  }

  /**
   * 记录API响应
   */
  apiResponse(method, url, status, duration) {
    const level = status >= 400 ? 'ERROR' : 'DEBUG'
    return this.log(level, `API Response: ${method} ${url}`, { status, duration: `${duration}ms` })
  }

  /**
   * 记录用户操作
   */
  userAction(action, details = {}) {
    return this.info(`User Action: ${action}`, details)
  }

  /**
   * 记录页面访问
   */
  pageView(pageName, params = {}) {
    return this.info(`Page View: ${pageName}`, params)
  }

  /**
   * 记录错误
   */
  exception(error, context = {}) {
    return this.error(error.message || String(error), {
      ...context,
      stack: error.stack,
      name: error.name
    })
  }

  /**
   * 保存到本地存储
   */
  saveToStorage(entry) {
    try {
      const key = 'frontend_logs'
      const stored = JSON.parse(localStorage.getItem(key) || '[]')
      stored.push(entry)
      
      // 只保留最近的日志
      while (stored.length > 100) {
        stored.shift()
      }
      
      localStorage.setItem(key, JSON.stringify(stored))
    } catch (e) {
      // 存储失败时静默处理
    }
  }

  /**
   * 获取存储的日志
   */
  getStoredLogs() {
    try {
      return JSON.parse(localStorage.getItem('frontend_logs') || '[]')
    } catch {
      return []
    }
  }

  /**
   * 清除存储的日志
   */
  clearStoredLogs() {
    localStorage.removeItem('frontend_logs')
    this.logs = []
  }

  /**
   * 获取内存中的日志
   */
  getLogs(level = null) {
    if (!level) {
      return [...this.logs]
    }
    return this.logs.filter(log => log.level === level)
  }

  /**
   * 导出日志
   */
  exportLogs() {
    const allLogs = [...this.getStoredLogs(), ...this.logs]
    const blob = new Blob([JSON.stringify(allLogs, null, 2)], { type: 'application/json' })
    const url = URL.createObjectURL(blob)
    const a = document.createElement('a')
    a.href = url
    a.download = `frontend-logs-${new Date().toISOString().split('T')[0]}.json`
    a.click()
    URL.revokeObjectURL(url)
  }
}

// 创建单例
const logger = new FrontendLogger()

// 全局错误处理
if (typeof window !== 'undefined') {
  window.addEventListener('error', (event) => {
    logger.exception(event.error || new Error(event.message), {
      filename: event.filename,
      lineno: event.lineno,
      colno: event.colno
    })
  })

  window.addEventListener('unhandledrejection', (event) => {
    logger.error('Unhandled Promise Rejection', {
      reason: event.reason?.message || String(event.reason)
    })
  })

  // 挂载到 window 供调试使用
  window.frontendLogger = logger
}

export default logger
export { FrontendLogger, LOG_LEVELS }
