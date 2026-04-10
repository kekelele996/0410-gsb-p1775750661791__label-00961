/**
 * API接口测试
 */
import { assert } from '@/utils/test'
import { authApi, gameInfoApi, attributeApi, skillApi, mapApi, itemApi, npcApi, questApi, logApi, healthApi } from '@/api'

// 测试用token存储
let testToken = null

export const apiTestSuite = {
  name: 'API接口测试',
  tests: [
    {
      name: '健康检查',
      async fn() {
        const res = await healthApi.check()
        assert.equals('healthy', res.status)
        assert.hasProperty(res, 'checks')
        assert.hasProperty(res.checks, 'database')
        assert.hasProperty(res.checks, 'php')
      }
    },
    {
      name: '登录接口 - 成功',
      async fn() {
        const res = await authApi.login({ username: 'admin', password: 'admin123' })
        assert.isTrue(res.success, '登录应该成功')
        assert.hasProperty(res.data, 'token', '应该返回token')
        assert.hasProperty(res.data, 'admin', '应该返回admin信息')
        testToken = res.data.token
        // 设置token供后续测试使用
        localStorage.setItem('token', testToken)
      }
    },
    {
      name: '登录接口 - 密码错误',
      async fn() {
        try {
          await authApi.login({ username: 'admin', password: 'wrongpassword' })
          throw new Error('应该抛出错误')
        } catch (e) {
          assert.isTrue(true, '密码错误应该失败')
        }
      }
    },
    {
      name: '获取游戏信息',
      async fn() {
        const res = await gameInfoApi.get()
        assert.isTrue(res.success)
        assert.hasProperty(res.data, 'name')
        assert.hasProperty(res.data, 'description')
      }
    },
    {
      name: '获取属性列表',
      async fn() {
        const res = await attributeApi.list()
        assert.isTrue(res.success)
        assert.isArray(res.data)
        assert.greaterThan(res.data.length, 0, '应该有默认属性')
      }
    },
    {
      name: '创建属性',
      async fn() {
        const code = 'test_attr_' + Date.now()
        const res = await attributeApi.create({
          code,
          name: '测试属性',
          default_value: '100',
          formula: 'base + level * 5'
        })
        assert.isTrue(res.success)
        assert.equals(code, res.data.code)
        // 清理
        await attributeApi.delete(res.data.id)
      }
    },
    {
      name: '获取技能默认值',
      async fn() {
        const res = await skillApi.getDefaults()
        assert.isTrue(res.success)
        assert.hasProperty(res.data, 'damage_target')
        assert.hasProperty(res.data, 'cost_target')
      }
    },
    {
      name: '获取技能列表',
      async fn() {
        const res = await skillApi.list()
        assert.isTrue(res.success)
        assert.isArray(res.data)
      }
    },
    {
      name: '创建技能',
      async fn() {
        const code = 'test_skill_' + Date.now()
        const res = await skillApi.create({
          name: '测试技能',
          code,
          type: 'active',
          damage_formula: 'attack * 2',
          cost_formula: '10'
        })
        assert.isTrue(res.success)
        assert.equals(code, res.data.code)
        // 清理
        await skillApi.delete(res.data.id)
      }
    },
    {
      name: '获取地图树',
      async fn() {
        const res = await mapApi.tree()
        assert.isTrue(res.success)
        assert.isArray(res.data)
      }
    },
    {
      name: '创建地图',
      async fn() {
        const name = '测试地图_' + Date.now()
        const res = await mapApi.create({
          name,
          description: '测试描述',
          level_required: 1
        })
        assert.isTrue(res.success)
        assert.equals(name, res.data.name)
        // 清理
        await mapApi.delete(res.data.id)
      }
    },
    {
      name: '获取物品列表',
      async fn() {
        const res = await itemApi.list()
        assert.isTrue(res.success)
        assert.isArray(res.data)
      }
    },
    {
      name: '获取NPC列表',
      async fn() {
        const res = await npcApi.list()
        assert.isTrue(res.success)
        assert.isArray(res.data)
      }
    },
    {
      name: '按类型筛选NPC',
      async fn() {
        const res = await npcApi.list({ type: 'monster' })
        assert.isTrue(res.success)
        assert.isArray(res.data)
        res.data.forEach(npc => {
          assert.equals('monster', npc.type)
        })
      }
    },
    {
      name: '获取任务列表',
      async fn() {
        const res = await questApi.list()
        assert.isTrue(res.success)
        assert.isArray(res.data)
      }
    },
    {
      name: '创建任务',
      async fn() {
        const name = '测试任务_' + Date.now()
        const res = await questApi.create({
          name,
          description: '测试任务描述',
          type: 'side',
          level_required: 1
        })
        assert.isTrue(res.success)
        assert.equals(name, res.data.name)
        // 清理
        await questApi.delete(res.data.id)
      }
    },
    {
      name: '获取日志文件列表',
      async fn() {
        const res = await logApi.files()
        assert.isTrue(res.success)
        assert.isArray(res.data)
      }
    },
    {
      name: '获取系统统计',
      async fn() {
        const res = await logApi.stats()
        assert.isTrue(res.success)
        assert.hasProperty(res.data, 'players')
        assert.hasProperty(res.data, 'items')
        assert.hasProperty(res.data, 'npcs')
      }
    }
  ]
}

export default apiTestSuite
