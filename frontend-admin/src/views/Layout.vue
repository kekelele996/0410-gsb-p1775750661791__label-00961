<template>
  <div class="layout">
    <aside class="layout-sidebar">
      <div class="logo">
        <div class="logo-icon">
          <el-icon><Aim /></el-icon>
        </div>
        <span class="logo-text">游戏工坊</span>
      </div>
      
      <div class="menu">
        <div class="menu-section">
          <div class="section-title">核心配置</div>
          <el-menu :default-active="route.path" router>
            <el-menu-item index="/game-info">
              <el-icon><Setting /></el-icon>
              <span>基本信息</span>
            </el-menu-item>
            <el-menu-item index="/attributes">
              <el-icon><DataLine /></el-icon>
              <span>属性定义</span>
            </el-menu-item>
            <el-menu-item index="/skills">
              <el-icon><MagicStick /></el-icon>
              <span>技能系统</span>
            </el-menu-item>
          </el-menu>
        </div>

        <div class="menu-section">
          <div class="section-title">内容管理</div>
          <el-menu :default-active="route.path" router>
            <el-menu-item index="/maps">
              <el-icon><MapLocation /></el-icon>
              <span>地图设计</span>
            </el-menu-item>
            <el-menu-item index="/items">
              <el-icon><Box /></el-icon>
              <span>物品道具</span>
            </el-menu-item>
            <el-menu-item index="/npcs">
              <el-icon><User /></el-icon>
              <span>NPC角色</span>
            </el-menu-item>
            <el-menu-item index="/quests">
              <el-icon><List /></el-icon>
              <span>任务系统</span>
            </el-menu-item>
          </el-menu>
        </div>

        <div class="menu-section">
          <div class="section-title">高级设置</div>
          <el-menu :default-active="route.path" router>
            <el-menu-item index="/equipment-categories">
              <el-icon><Medal /></el-icon>
              <span>装备类别</span>
            </el-menu-item>
            <el-menu-item index="/page-templates">
              <el-icon><Document /></el-icon>
              <span>页面模板</span>
            </el-menu-item>
            <el-menu-item index="/events">
              <el-icon><Lightning /></el-icon>
              <span>公共事件</span>
            </el-menu-item>
          </el-menu>
        </div>

        <div class="menu-section">
          <div class="section-title">运营管理</div>
          <el-menu :default-active="route.path" router>
            <el-menu-item index="/players">
              <el-icon><User /></el-icon>
              <span>玩家管理</span>
            </el-menu-item>
            <el-menu-item index="/logs">
              <el-icon><DataAnalysis /></el-icon>
              <span>日志监控</span>
            </el-menu-item>
          </el-menu>
        </div>
      </div>

      <div class="sidebar-footer">
        <div class="version">v1.0.0</div>
      </div>
    </aside>

    <main class="layout-main">
      <header class="layout-header">
        <div class="header-left">
          <h1 class="page-title">{{ route.meta.title }}</h1>
        </div>
        
        <div class="header-right">
          <div class="header-actions">
            <button class="action-btn" title="刷新" @click="handleRefresh">
              <el-icon><Refresh /></el-icon>
            </button>
            <button class="action-btn" title="全屏" @click="toggleFullscreen">
              <el-icon><FullScreen /></el-icon>
            </button>
          </div>

          <el-dropdown @command="handleCommand">
            <div class="user-dropdown">
              <div class="avatar">
                {{ (authStore.admin?.nickname || authStore.admin?.username || 'A').charAt(0).toUpperCase() }}
              </div>
              <div class="user-info">
                <div class="name">{{ authStore.admin?.nickname || authStore.admin?.username }}</div>
                <div class="role">管理员</div>
              </div>
              <el-icon><ArrowDown /></el-icon>
            </div>
            <template #dropdown>
              <el-dropdown-menu>
                <el-dropdown-item command="logout">
                  <el-icon><SwitchButton /></el-icon> 退出登录
                </el-dropdown-item>
              </el-dropdown-menu>
            </template>
          </el-dropdown>
        </div>
      </header>

      <div class="layout-content">
        <router-view />
      </div>
    </main>
  </div>
</template>

<script setup>
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { ElMessage } from 'element-plus'
import { Aim, Refresh, FullScreen, ArrowDown, SwitchButton, Lightning, Setting, DataLine, MagicStick, MapLocation, Box, User, List, Medal, Document, DataAnalysis } from '@element-plus/icons-vue'

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()

const handleCommand = (cmd) => {
  if (cmd === 'logout') {
    authStore.logout()
    ElMessage.success('已退出登录')
    router.push('/login')
  }
}

const handleRefresh = () => {
  ElMessage.success('刷新成功')
  setTimeout(() => {
    window.location.reload()
  }, 500)
}

const toggleFullscreen = () => {
  if (!document.fullscreenElement) {
    document.documentElement.requestFullscreen()
  } else {
    document.exitFullscreen()
  }
}
</script>

<style scoped>
.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.2s ease, transform 0.2s ease;
}

.fade-enter-from {
  opacity: 0;
  transform: translateY(10px);
}

.fade-leave-to {
  opacity: 0;
  transform: translateY(-10px);
}
</style>
