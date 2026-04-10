import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const routes = [
  {
    path: '/login',
    name: 'Login',
    component: () => import('@/views/Login.vue'),
    meta: { public: true }
  },
  {
    path: '/',
    component: () => import('@/views/Layout.vue'),
    redirect: '/game-info',
    children: [
      { path: 'game-info', name: 'GameInfo', component: () => import('@/views/GameInfo.vue'), meta: { title: '基本信息' } },
      { path: 'players', name: 'Players', component: () => import('@/views/Players.vue'), meta: { title: '玩家管理' } },
      { path: 'attributes', name: 'Attributes', component: () => import('@/views/Attributes.vue'), meta: { title: '定义属性' } },
      { path: 'equipment-categories', name: 'EquipmentCategories', component: () => import('@/views/EquipmentCategories.vue'), meta: { title: '装备类别' } },
      { path: 'skills', name: 'Skills', component: () => import('@/views/Skills.vue'), meta: { title: '定义技能' } },
      { path: 'quests', name: 'Quests', component: () => import('@/views/Quests.vue'), meta: { title: '任务管理' } },
      { path: 'maps', name: 'Maps', component: () => import('@/views/Maps.vue'), meta: { title: '设计地图' } },
      { path: 'page-templates', name: 'PageTemplates', component: () => import('@/views/PageTemplates.vue'), meta: { title: '页面模板' } },
      { path: 'items', name: 'Items', component: () => import('@/views/Items.vue'), meta: { title: '设计物品' } },
      { path: 'npcs', name: 'Npcs', component: () => import('@/views/Npcs.vue'), meta: { title: '电脑人物' } },
      { path: 'events', name: 'Events', component: () => import('@/views/Events.vue'), meta: { title: '公共事件' } },
      { path: 'logs', name: 'Logs', component: () => import('@/views/Logs.vue'), meta: { title: '日志监控' } },
    ]
  }
]

const router = createRouter({
  history: createWebHistory(),
  routes
})

router.beforeEach((to, from, next) => {
  const authStore = useAuthStore()
  
  if (to.meta.public) {
    next()
  } else if (!authStore.token) {
    next('/login')
  } else {
    next()
  }
})

export default router
