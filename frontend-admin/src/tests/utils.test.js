/**
 * 工具函数测试
 */
import { assert } from '@/utils/test'

// 模拟一些工具函数
const utils = {
  // 格式化日期
  formatDate(date) {
    if (!date) return ''
    const d = new Date(date)
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
  },

  // 格式化金额
  formatMoney(value) {
    if (value === null || value === undefined) return '0'
    return Number(value).toLocaleString()
  },

  // 解析JSON安全
  safeParseJSON(str, defaultValue = null) {
    try {
      return JSON.parse(str)
    } catch {
      return defaultValue
    }
  },

  // 深拷贝
  deepClone(obj) {
    return JSON.parse(JSON.stringify(obj))
  },

  // 防抖
  debounce(fn, delay) {
    let timer = null
    return function(...args) {
      clearTimeout(timer)
      timer = setTimeout(() => fn.apply(this, args), delay)
    }
  },

  // 验证公式语法
  validateFormula(formula) {
    if (!formula) return true
    // 简单验证：只允许字母、数字、运算符、括号、点、下划线
    return /^[a-zA-Z0-9_\s\+\-\*\/\(\)\.\>\<\=]+$/.test(formula)
  },

  // 生成唯一ID
  generateId() {
    return Date.now().toString(36) + Math.random().toString(36).substr(2)
  }
}

export const utilsTestSuite = {
  name: '工具函数测试',
  tests: [
    {
      name: 'formatDate - 正常日期',
      fn() {
        const result = utils.formatDate('2024-03-15')
        assert.equals('2024-03-15', result)
      }
    },
    {
      name: 'formatDate - 空值',
      fn() {
        assert.equals('', utils.formatDate(null))
        assert.equals('', utils.formatDate(undefined))
        assert.equals('', utils.formatDate(''))
      }
    },
    {
      name: 'formatMoney - 正常数值',
      fn() {
        assert.equals('1,000', utils.formatMoney(1000))
        assert.equals('1,000,000', utils.formatMoney(1000000))
      }
    },
    {
      name: 'formatMoney - 边界值',
      fn() {
        assert.equals('0', utils.formatMoney(0))
        assert.equals('0', utils.formatMoney(null))
        assert.equals('0', utils.formatMoney(undefined))
      }
    },
    {
      name: 'safeParseJSON - 有效JSON',
      fn() {
        const result = utils.safeParseJSON('{"name":"test"}')
        assert.equals('test', result.name)
      }
    },
    {
      name: 'safeParseJSON - 无效JSON',
      fn() {
        const result = utils.safeParseJSON('invalid json', {})
        assert.isTrue(typeof result === 'object')
      }
    },
    {
      name: 'deepClone - 对象克隆',
      fn() {
        const original = { a: 1, b: { c: 2 } }
        const cloned = utils.deepClone(original)
        
        assert.equals(original.a, cloned.a)
        assert.equals(original.b.c, cloned.b.c)
        
        // 修改克隆不影响原对象
        cloned.b.c = 999
        assert.equals(2, original.b.c)
      }
    },
    {
      name: 'validateFormula - 有效公式',
      fn() {
        assert.isTrue(utils.validateFormula('hp + 100'))
        assert.isTrue(utils.validateFormula('attack * 1.5 - target.defense'))
        assert.isTrue(utils.validateFormula('base + level * 10'))
        assert.isTrue(utils.validateFormula('exp >= level * 100'))
      }
    },
    {
      name: 'validateFormula - 无效公式',
      fn() {
        assert.isFalse(utils.validateFormula('hp + 100; DROP TABLE'))
        assert.isFalse(utils.validateFormula('eval("bad")'))
      }
    },
    {
      name: 'validateFormula - 空值',
      fn() {
        assert.isTrue(utils.validateFormula(''))
        assert.isTrue(utils.validateFormula(null))
      }
    },
    {
      name: 'generateId - 唯一性',
      fn() {
        const ids = new Set()
        for (let i = 0; i < 100; i++) {
          ids.add(utils.generateId())
        }
        assert.equals(100, ids.size, '生成的ID应该唯一')
      }
    }
  ]
}

export default utilsTestSuite
