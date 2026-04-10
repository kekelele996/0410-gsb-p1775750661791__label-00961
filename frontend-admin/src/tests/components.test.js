/**
 * 组件功能测试
 */
import { assert } from '@/utils/test'

// 模拟组件相关的工具函数
const componentUtils = {
  // 表单验证规则生成
  createRules(fields) {
    const rules = {}
    fields.forEach(field => {
      rules[field.name] = []
      if (field.required) {
        rules[field.name].push({
          required: true,
          message: `${field.label}不能为空`,
          trigger: 'blur'
        })
      }
      if (field.maxLength) {
        rules[field.name].push({
          max: field.maxLength,
          message: `${field.label}不能超过${field.maxLength}个字符`,
          trigger: 'blur'
        })
      }
      if (field.pattern) {
        rules[field.name].push({
          pattern: field.pattern,
          message: field.patternMessage || '格式不正确',
          trigger: 'blur'
        })
      }
    })
    return rules
  },

  // 表格数据格式化
  formatTableData(data, columns) {
    return data.map(row => {
      const formatted = { ...row }
      columns.forEach(col => {
        if (col.formatter && formatted[col.prop] !== undefined) {
          formatted[`${col.prop}_formatted`] = col.formatter(formatted[col.prop])
        }
      })
      return formatted
    })
  },

  // 树形数据转换
  listToTree(list, parentKey = 'parent_id', idKey = 'id') {
    const map = {}
    const roots = []
    
    list.forEach(item => {
      map[item[idKey]] = { ...item, children: [] }
    })
    
    list.forEach(item => {
      const node = map[item[idKey]]
      if (item[parentKey] && map[item[parentKey]]) {
        map[item[parentKey]].children.push(node)
      } else {
        roots.push(node)
      }
    })
    
    return roots
  },

  // 树形数据扁平化
  treeToList(tree, childrenKey = 'children') {
    const result = []
    const traverse = (nodes, level = 0) => {
      nodes.forEach(node => {
        const { [childrenKey]: children, ...rest } = node
        result.push({ ...rest, _level: level })
        if (children && children.length) {
          traverse(children, level + 1)
        }
      })
    }
    traverse(tree)
    return result
  },

  // 分页计算
  calculatePagination(total, pageSize, currentPage) {
    const totalPages = Math.ceil(total / pageSize)
    const start = (currentPage - 1) * pageSize + 1
    const end = Math.min(currentPage * pageSize, total)
    return {
      totalPages,
      start,
      end,
      hasNext: currentPage < totalPages,
      hasPrev: currentPage > 1
    }
  }
}

export const componentsTestSuite = {
  name: '组件工具函数测试',
  tests: [
    {
      name: 'createRules - 必填规则',
      fn() {
        const rules = componentUtils.createRules([
          { name: 'username', label: '用户名', required: true }
        ])
        assert.hasProperty(rules, 'username')
        assert.equals(1, rules.username.length)
        assert.isTrue(rules.username[0].required)
      }
    },
    {
      name: 'createRules - 长度限制',
      fn() {
        const rules = componentUtils.createRules([
          { name: 'name', label: '名称', maxLength: 50 }
        ])
        assert.equals(50, rules.name[0].max)
      }
    },
    {
      name: 'createRules - 正则验证',
      fn() {
        const rules = componentUtils.createRules([
          { name: 'code', label: '代码', pattern: /^[a-z_]+$/, patternMessage: '只能包含小写字母和下划线' }
        ])
        assert.isDefined(rules.code[0].pattern)
      }
    },
    {
      name: 'formatTableData - 基本格式化',
      fn() {
        const data = [{ id: 1, price: 1000 }]
        const columns = [
          { prop: 'price', formatter: v => `¥${v}` }
        ]
        const result = componentUtils.formatTableData(data, columns)
        assert.equals('¥1000', result[0].price_formatted)
      }
    },
    {
      name: 'listToTree - 转换树形结构',
      fn() {
        const list = [
          { id: 1, parent_id: null, name: '根节点' },
          { id: 2, parent_id: 1, name: '子节点1' },
          { id: 3, parent_id: 1, name: '子节点2' },
          { id: 4, parent_id: 2, name: '孙节点' }
        ]
        const tree = componentUtils.listToTree(list)
        
        assert.equals(1, tree.length)
        assert.equals(2, tree[0].children.length)
        assert.equals(1, tree[0].children[0].children.length)
      }
    },
    {
      name: 'listToTree - 空列表',
      fn() {
        const tree = componentUtils.listToTree([])
        assert.equals(0, tree.length)
      }
    },
    {
      name: 'treeToList - 扁平化',
      fn() {
        const tree = [
          {
            id: 1,
            name: '根',
            children: [
              { id: 2, name: '子1', children: [] },
              { id: 3, name: '子2', children: [] }
            ]
          }
        ]
        const list = componentUtils.treeToList(tree)
        
        assert.equals(3, list.length)
        assert.equals(0, list[0]._level)
        assert.equals(1, list[1]._level)
      }
    },
    {
      name: 'calculatePagination - 基本计算',
      fn() {
        const result = componentUtils.calculatePagination(100, 10, 1)
        
        assert.equals(10, result.totalPages)
        assert.equals(1, result.start)
        assert.equals(10, result.end)
        assert.isTrue(result.hasNext)
        assert.isFalse(result.hasPrev)
      }
    },
    {
      name: 'calculatePagination - 最后一页',
      fn() {
        const result = componentUtils.calculatePagination(95, 10, 10)
        
        assert.equals(91, result.start)
        assert.equals(95, result.end)
        assert.isFalse(result.hasNext)
        assert.isTrue(result.hasPrev)
      }
    },
    {
      name: 'calculatePagination - 中间页',
      fn() {
        const result = componentUtils.calculatePagination(100, 10, 5)
        
        assert.equals(41, result.start)
        assert.equals(50, result.end)
        assert.isTrue(result.hasNext)
        assert.isTrue(result.hasPrev)
      }
    }
  ]
}

export default componentsTestSuite
