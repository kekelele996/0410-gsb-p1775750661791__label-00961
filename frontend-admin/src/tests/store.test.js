/**
 * Store状态管理测试
 */
import { assert } from '@/utils/test'
import { useAuthStore } from '@/stores/auth'
import { setActivePinia, createPinia } from 'pinia'

export const storeTestSuite = {
  name: 'Store状态管理测试',
  tests: [
    {
      name: 'AuthStore - 初始状态',
      fn() {
        setActivePinia(createPinia())
        const authStore = useAuthStore()
        
        // 清除localStorage
        localStorage.removeItem('token')
        localStorage.removeItem('admin')
        
        // 重新创建store
        setActivePinia(createPinia())
        const freshStore = useAuthStore()
        
        assert.equals('', freshStore.token)
        assert.isNull(freshStore.admin)
      }
    },
    {
      name: 'AuthStore - 登录成功',
      async fn() {
        setActivePinia(createPinia())
        const authStore = useAuthStore()
        
        await authStore.login('admin', 'admin123')
        
        assert.isTrue(authStore.token.length > 0, 'Token应该不为空')
        assert.isNotNull(authStore.admin, 'Admin应该不为空')
        assert.hasProperty(authStore.admin, 'username')
      }
    },
    {
      name: 'AuthStore - 登录后token持久化',
      async fn() {
        setActivePinia(createPinia())
        const authStore = useAuthStore()
        
        await authStore.login('admin', 'admin123')
        const savedToken = localStorage.getItem('token')
        
        assert.equals(authStore.token, savedToken, 'Token应该保存到localStorage')
      }
    },
    {
      name: 'AuthStore - 登出',
      async fn() {
        setActivePinia(createPinia())
        const authStore = useAuthStore()
        
        await authStore.login('admin', 'admin123')
        authStore.logout()
        
        assert.equals('', authStore.token)
        assert.isNull(authStore.admin)
        assert.isNull(localStorage.getItem('token'))
      }
    },
    {
      name: 'AuthStore - 登录失败',
      async fn() {
        setActivePinia(createPinia())
        const authStore = useAuthStore()
        
        try {
          await authStore.login('admin', 'wrongpassword')
          throw new Error('应该抛出错误')
        } catch (e) {
          assert.equals('', authStore.token)
        }
      }
    }
  ]
}

export default storeTestSuite
