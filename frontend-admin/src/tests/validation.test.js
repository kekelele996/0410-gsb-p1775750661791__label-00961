/**
 * 表单验证测试
 */
import { assert } from '@/utils/test'

// 验证工具函数
const validators = {
  // 验证代码格式（只允许字母、数字、下划线，以字母开头）
  isValidCode(code) {
    if (!code) return false
    return /^[a-zA-Z][a-zA-Z0-9_]*$/.test(code)
  },

  // 验证公式语法
  isValidFormula(formula) {
    if (!formula) return true
    // 只允许字母、数字、运算符、括号、点、下划线、空格
    if (!/^[a-zA-Z0-9_\s\+\-\*\/\(\)\.\>\<\=\!]+$/.test(formula)) {
      return false
    }
    // 检查括号匹配
    let depth = 0
    for (const char of formula) {
      if (char === '(') depth++
      if (char === ')') depth--
      if (depth < 0) return false
    }
    return depth === 0
  },

  // 验证JSON字符串
  isValidJSON(str) {
    if (!str) return true
    try {
      JSON.parse(str)
      return true
    } catch {
      return false
    }
  },

  // 验证数值范围
  isInRange(value, min, max) {
    const num = Number(value)
    if (isNaN(num)) return false
    return num >= min && num <= max
  },

  // 验证正整数
  isPositiveInteger(value) {
    const num = Number(value)
    return Number.isInteger(num) && num > 0
  },

  // 验证非负整数
  isNonNegativeInteger(value) {
    const num = Number(value)
    return Number.isInteger(num) && num >= 0
  },

  // 验证百分比（0-100）
  isValidPercentage(value) {
    const num = Number(value)
    return !isNaN(num) && num >= 0 && num <= 100
  },

  // 验证颜色代码
  isValidColor(color) {
    if (!color) return false
    return /^#([0-9A-Fa-f]{3}|[0-9A-Fa-f]{6})$/.test(color)
  },

  // 验证URL
  isValidURL(url) {
    if (!url) return false
    try {
      new URL(url)
      return true
    } catch {
      return false
    }
  }
}

export const validationTestSuite = {
  name: '表单验证测试',
  tests: [
    {
      name: 'isValidCode - 有效代码',
      fn() {
        assert.isTrue(validators.isValidCode('hp'))
        assert.isTrue(validators.isValidCode('max_hp'))
        assert.isTrue(validators.isValidCode('attack1'))
        assert.isTrue(validators.isValidCode('PlayerLevel'))
      }
    },
    {
      name: 'isValidCode - 无效代码',
      fn() {
        assert.isFalse(validators.isValidCode(''))
        assert.isFalse(validators.isValidCode('123abc'))
        assert.isFalse(validators.isValidCode('_test'))
        assert.isFalse(validators.isValidCode('test-code'))
        assert.isFalse(validators.isValidCode('test code'))
      }
    },
    {
      name: 'isValidFormula - 有效公式',
      fn() {
        assert.isTrue(validators.isValidFormula('hp + 100'))
        assert.isTrue(validators.isValidFormula('attack * 2 - target.defense'))
        assert.isTrue(validators.isValidFormula('(base + level) * 1.5'))
        assert.isTrue(validators.isValidFormula('exp >= level * 100'))
        assert.isTrue(validators.isValidFormula(''))
        assert.isTrue(validators.isValidFormula(null))
      }
    },
    {
      name: 'isValidFormula - 无效公式',
      fn() {
        assert.isFalse(validators.isValidFormula('hp + 100; DROP TABLE'))
        assert.isFalse(validators.isValidFormula('eval("bad")'))
        assert.isFalse(validators.isValidFormula('((hp + 100)'))
        assert.isFalse(validators.isValidFormula('hp + 100))'))
      }
    },
    {
      name: 'isValidJSON - 有效JSON',
      fn() {
        assert.isTrue(validators.isValidJSON('{"name": "test"}'))
        assert.isTrue(validators.isValidJSON('[1, 2, 3]'))
        assert.isTrue(validators.isValidJSON('null'))
        assert.isTrue(validators.isValidJSON(''))
      }
    },
    {
      name: 'isValidJSON - 无效JSON',
      fn() {
        assert.isFalse(validators.isValidJSON('{name: "test"}'))
        assert.isFalse(validators.isValidJSON('undefined'))
        assert.isFalse(validators.isValidJSON('{'))
      }
    },
    {
      name: 'isInRange - 范围验证',
      fn() {
        assert.isTrue(validators.isInRange(50, 0, 100))
        assert.isTrue(validators.isInRange(0, 0, 100))
        assert.isTrue(validators.isInRange(100, 0, 100))
        assert.isFalse(validators.isInRange(-1, 0, 100))
        assert.isFalse(validators.isInRange(101, 0, 100))
        assert.isFalse(validators.isInRange('abc', 0, 100))
      }
    },
    {
      name: 'isPositiveInteger - 正整数验证',
      fn() {
        assert.isTrue(validators.isPositiveInteger(1))
        assert.isTrue(validators.isPositiveInteger(100))
        assert.isFalse(validators.isPositiveInteger(0))
        assert.isFalse(validators.isPositiveInteger(-1))
        assert.isFalse(validators.isPositiveInteger(1.5))
      }
    },
    {
      name: 'isNonNegativeInteger - 非负整数验证',
      fn() {
        assert.isTrue(validators.isNonNegativeInteger(0))
        assert.isTrue(validators.isNonNegativeInteger(1))
        assert.isFalse(validators.isNonNegativeInteger(-1))
        assert.isFalse(validators.isNonNegativeInteger(1.5))
      }
    },
    {
      name: 'isValidPercentage - 百分比验证',
      fn() {
        assert.isTrue(validators.isValidPercentage(0))
        assert.isTrue(validators.isValidPercentage(50))
        assert.isTrue(validators.isValidPercentage(100))
        assert.isTrue(validators.isValidPercentage(50.5))
        assert.isFalse(validators.isValidPercentage(-1))
        assert.isFalse(validators.isValidPercentage(101))
      }
    },
    {
      name: 'isValidColor - 颜色代码验证',
      fn() {
        assert.isTrue(validators.isValidColor('#fff'))
        assert.isTrue(validators.isValidColor('#FFF'))
        assert.isTrue(validators.isValidColor('#ffffff'))
        assert.isTrue(validators.isValidColor('#FFFFFF'))
        assert.isFalse(validators.isValidColor('fff'))
        assert.isFalse(validators.isValidColor('#ffff'))
        assert.isFalse(validators.isValidColor('#gggggg'))
      }
    },
    {
      name: 'isValidURL - URL验证',
      fn() {
        assert.isTrue(validators.isValidURL('http://example.com'))
        assert.isTrue(validators.isValidURL('https://example.com/path'))
        assert.isFalse(validators.isValidURL(''))
        assert.isFalse(validators.isValidURL('not-a-url'))
        assert.isFalse(validators.isValidURL('example.com'))
      }
    }
  ]
}

export default validationTestSuite
