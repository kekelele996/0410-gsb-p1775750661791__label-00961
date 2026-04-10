/**
 * 前端测试工具类
 */

class TestRunner {
  constructor() {
    this.results = []
    this.passed = 0
    this.failed = 0
    this.skipped = 0
    this.startTime = 0
  }

  async run(testSuites) {
    this.startTime = Date.now()
    
    console.log('\n%c╔══════════════════════════════════════════════════════════════╗', 'color: #409EFF')
    console.log('%c║           WAP游戏开发平台 - 前端测试                          ║', 'color: #409EFF')
    console.log('%c╚══════════════════════════════════════════════════════════════╝', 'color: #409EFF')
    console.log('')

    for (const suite of testSuites) {
      console.log(`%c▶ Running ${suite.name}`, 'color: #E6A23C; font-weight: bold')
      
      // 运行 beforeAll
      if (suite.beforeAll) {
        try {
          await suite.beforeAll()
        } catch (error) {
          console.log(`  %c✗ beforeAll failed: ${error.message}`, 'color: #F56C6C')
          continue
        }
      }
      
      for (const test of suite.tests) {
        // 检查是否跳过
        if (test.skip) {
          this.skipped++
          this.results.push({ suite: suite.name, test: test.name, status: 'SKIP' })
          console.log(`  %c○ ${test.name} (skipped)`, 'color: #909399')
          continue
        }
        
        try {
          // 运行 beforeEach
          if (suite.beforeEach) {
            await suite.beforeEach()
          }
          
          const startTime = Date.now()
          await test.fn()
          const duration = Date.now() - startTime
          
          this.passed++
          this.results.push({ suite: suite.name, test: test.name, status: 'PASS', duration })
          console.log(`  %c✓ ${test.name} %c(${duration}ms)`, 'color: #67C23A', 'color: #909399')
          
          // 运行 afterEach
          if (suite.afterEach) {
            await suite.afterEach()
          }
        } catch (error) {
          this.failed++
          this.results.push({ suite: suite.name, test: test.name, status: 'FAIL', error: error.message })
          console.log(`  %c✗ ${test.name}: ${error.message}`, 'color: #F56C6C')
        }
      }
      
      // 运行 afterAll
      if (suite.afterAll) {
        try {
          await suite.afterAll()
        } catch (error) {
          console.log(`  %c✗ afterAll failed: ${error.message}`, 'color: #F56C6C')
        }
      }
      
      console.log('')
    }

    this.printSummary()
    return this.failed === 0
  }

  printSummary() {
    const duration = Date.now() - this.startTime
    const total = this.passed + this.failed + this.skipped
    
    console.log('%c══════════════════════════════════════════════════════════════════', 'color: #909399')
    console.log('%c                         测试结果汇总                              ', 'color: #409EFF; font-weight: bold')
    console.log('%c══════════════════════════════════════════════════════════════════', 'color: #909399')
    console.log('')
    console.log(`  总计: ${total} 个测试 (${duration}ms)`)
    console.log(`  %c通过: ${this.passed} ✓`, 'color: #67C23A')
    if (this.failed > 0) {
      console.log(`  %c失败: ${this.failed} ✗`, 'color: #F56C6C')
    }
    if (this.skipped > 0) {
      console.log(`  %c跳过: ${this.skipped} ○`, 'color: #909399')
    }
    console.log('')

    if (this.failed > 0) {
      console.log('%c失败的测试:', 'color: #F56C6C; font-weight: bold')
      this.results.filter(r => r.status === 'FAIL').forEach(r => {
        console.log(`  %c✗ ${r.suite} > ${r.test}`, 'color: #F56C6C')
        console.log(`    ${r.error}`)
      })
    } else {
      console.log('%c所有测试通过! ✓', 'color: #67C23A; font-weight: bold')
    }
  }

  getResults() {
    return {
      total: this.passed + this.failed + this.skipped,
      passed: this.passed,
      failed: this.failed,
      skipped: this.skipped,
      results: this.results
    }
  }
}

// 断言函数
export const assert = {
  equals(expected, actual, message = '') {
    if (expected !== actual) {
      throw new Error(message || `Expected ${JSON.stringify(expected)}, got ${JSON.stringify(actual)}`)
    }
  },

  notEquals(expected, actual, message = '') {
    if (expected === actual) {
      throw new Error(message || `Expected not ${JSON.stringify(expected)}`)
    }
  },

  deepEquals(expected, actual, message = '') {
    if (JSON.stringify(expected) !== JSON.stringify(actual)) {
      throw new Error(message || `Expected ${JSON.stringify(expected)}, got ${JSON.stringify(actual)}`)
    }
  },

  isTrue(condition, message = '') {
    if (!condition) {
      throw new Error(message || 'Expected true')
    }
  },

  isFalse(condition, message = '') {
    if (condition) {
      throw new Error(message || 'Expected false')
    }
  },

  isNull(value, message = '') {
    if (value !== null) {
      throw new Error(message || `Expected null, got ${JSON.stringify(value)}`)
    }
  },

  isNotNull(value, message = '') {
    if (value === null) {
      throw new Error(message || 'Expected non-null value')
    }
  },

  isDefined(value, message = '') {
    if (value === undefined) {
      throw new Error(message || 'Expected defined value')
    }
  },

  isUndefined(value, message = '') {
    if (value !== undefined) {
      throw new Error(message || `Expected undefined, got ${JSON.stringify(value)}`)
    }
  },

  isArray(value, message = '') {
    if (!Array.isArray(value)) {
      throw new Error(message || `Expected array, got ${typeof value}`)
    }
  },

  isObject(value, message = '') {
    if (typeof value !== 'object' || value === null || Array.isArray(value)) {
      throw new Error(message || `Expected object, got ${typeof value}`)
    }
  },

  isString(value, message = '') {
    if (typeof value !== 'string') {
      throw new Error(message || `Expected string, got ${typeof value}`)
    }
  },

  isNumber(value, message = '') {
    if (typeof value !== 'number' || isNaN(value)) {
      throw new Error(message || `Expected number, got ${typeof value}`)
    }
  },

  isFunction(value, message = '') {
    if (typeof value !== 'function') {
      throw new Error(message || `Expected function, got ${typeof value}`)
    }
  },

  hasProperty(obj, prop, message = '') {
    if (!(prop in obj)) {
      throw new Error(message || `Expected property ${prop}`)
    }
  },

  hasProperties(obj, props, message = '') {
    for (const prop of props) {
      if (!(prop in obj)) {
        throw new Error(message || `Expected property ${prop}`)
      }
    }
  },

  lengthOf(arr, length, message = '') {
    if (arr.length !== length) {
      throw new Error(message || `Expected length ${length}, got ${arr.length}`)
    }
  },

  greaterThan(value, threshold, message = '') {
    if (value <= threshold) {
      throw new Error(message || `Expected ${value} > ${threshold}`)
    }
  },

  greaterThanOrEqual(value, threshold, message = '') {
    if (value < threshold) {
      throw new Error(message || `Expected ${value} >= ${threshold}`)
    }
  },

  lessThan(value, threshold, message = '') {
    if (value >= threshold) {
      throw new Error(message || `Expected ${value} < ${threshold}`)
    }
  },

  lessThanOrEqual(value, threshold, message = '') {
    if (value > threshold) {
      throw new Error(message || `Expected ${value} <= ${threshold}`)
    }
  },

  contains(arr, item, message = '') {
    if (!arr.includes(item)) {
      throw new Error(message || `Expected array to contain ${JSON.stringify(item)}`)
    }
  },

  notContains(arr, item, message = '') {
    if (arr.includes(item)) {
      throw new Error(message || `Expected array not to contain ${JSON.stringify(item)}`)
    }
  },

  matches(value, regex, message = '') {
    if (!regex.test(value)) {
      throw new Error(message || `Expected ${value} to match ${regex}`)
    }
  },

  throws(fn, message = '') {
    let threw = false
    try {
      fn()
    } catch {
      threw = true
    }
    if (!threw) {
      throw new Error(message || 'Expected function to throw')
    }
  },

  async rejects(promise, message = '') {
    let rejected = false
    try {
      await promise
    } catch {
      rejected = true
    }
    if (!rejected) {
      throw new Error(message || 'Expected promise to reject')
    }
  },

  async resolves(promise, message = '') {
    try {
      await promise
    } catch (e) {
      throw new Error(message || `Expected promise to resolve, but rejected with: ${e.message}`)
    }
  },

  isEmpty(value, message = '') {
    const empty = value === '' || value === null || value === undefined || 
                  (Array.isArray(value) && value.length === 0) ||
                  (typeof value === 'object' && Object.keys(value).length === 0)
    if (!empty) {
      throw new Error(message || `Expected empty value, got ${JSON.stringify(value)}`)
    }
  },

  isNotEmpty(value, message = '') {
    const empty = value === '' || value === null || value === undefined || 
                  (Array.isArray(value) && value.length === 0) ||
                  (typeof value === 'object' && Object.keys(value).length === 0)
    if (empty) {
      throw new Error(message || 'Expected non-empty value')
    }
  }
}

export const createTestRunner = () => new TestRunner()
export default { assert, createTestRunner }
