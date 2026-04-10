<template>
  <div class="status-screen">
    <!-- 角色头像卡片 -->
    <div class="profile-card">
      <div class="profile-avatar">
        <span class="avatar-icon">⚔️</span>
        <div class="level-badge">Lv.{{ player.level }}</div>
      </div>
      <div class="profile-info">
        <h2 class="profile-name">{{ player.nickname || player.username }}</h2>
        <p class="profile-class">冒险者</p>
        <div class="exp-bar">
          <div class="exp-fill" :style="{ width: expPercent + '%' }"></div>
          <span class="exp-text">EXP {{ player.exp }} / {{ nextLevelExp }}</span>
        </div>
      </div>
    </div>

    <!-- 生命魔法条 -->
    <div class="vital-bars">
      <div class="vital-item">
        <div class="vital-header">
          <span class="vital-icon">❤️</span>
          <span class="vital-label">生命值</span>
          <span class="vital-value">{{ attrs.hp }} / {{ attrs.max_hp }}</span>
        </div>
        <div class="vital-bar-container">
          <div class="vital-bar hp" :style="{ width: hpPercent + '%' }"></div>
        </div>
      </div>
      <div class="vital-item">
        <div class="vital-header">
          <span class="vital-icon">💧</span>
          <span class="vital-label">魔法值</span>
          <span class="vital-value">{{ attrs.mp }} / {{ attrs.max_mp }}</span>
        </div>
        <div class="vital-bar-container">
          <div class="vital-bar mp" :style="{ width: mpPercent + '%' }"></div>
        </div>
      </div>
    </div>

    <!-- 属性面板 -->
    <div class="stats-panel">
      <h3 class="panel-title">
        <span class="title-icon">📊</span>
        基础属性
      </h3>
      <div class="stats-grid">
        <div class="stat-item">
          <span class="stat-icon">⚔️</span>
          <span class="stat-name">攻击力</span>
          <span class="stat-value">{{ attrs.attack }}</span>
        </div>
        <div class="stat-item">
          <span class="stat-icon">🛡️</span>
          <span class="stat-name">防御力</span>
          <span class="stat-value">{{ attrs.defense }}</span>
        </div>
        <div class="stat-item">
          <span class="stat-icon">💨</span>
          <span class="stat-name">速度</span>
          <span class="stat-value">{{ attrs.speed }}</span>
        </div>
        <div class="stat-item">
          <span class="stat-icon">💰</span>
          <span class="stat-name">金币</span>
          <span class="stat-value gold">{{ attrs.gold }}</span>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  player: Object
})

const attrs = computed(() => props.player?.attributes || {})

const hpPercent = computed(() => {
  const hp = attrs.value.hp || 0
  const maxHp = attrs.value.max_hp || 100
  return Math.round((hp / maxHp) * 100)
})

const mpPercent = computed(() => {
  const mp = attrs.value.mp || 0
  const maxMp = attrs.value.max_mp || 50
  return Math.round((mp / maxMp) * 100)
})

const nextLevelExp = computed(() => props.player?.level * 100 || 100)

const expPercent = computed(() => {
  const exp = props.player?.exp || 0
  return Math.min(100, Math.round((exp / nextLevelExp.value) * 100))
})
</script>

<style scoped>
.status-screen {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

/* 角色卡片 */
.profile-card {
  background: linear-gradient(135deg, var(--bg-secondary) 0%, var(--bg-card) 100%);
  border: 1px solid var(--border);
  border-radius: 16px;
  padding: 20px;
  display: flex;
  gap: 16px;
  align-items: center;
}

.profile-avatar {
  position: relative;
  width: 72px;
  height: 72px;
  background: linear-gradient(135deg, var(--accent) 0%, var(--accent-light) 100%);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  box-shadow: 0 4px 15px rgba(233, 69, 96, 0.3);
}

.avatar-icon {
  font-size: 32px;
}

.level-badge {
  position: absolute;
  bottom: -4px;
  right: -4px;
  background: var(--bg-primary);
  border: 2px solid var(--accent);
  border-radius: 10px;
  padding: 2px 8px;
  font-size: 11px;
  font-weight: 700;
  color: var(--accent-light);
}

.profile-info {
  flex: 1;
  min-width: 0;
}

.profile-name {
  font-size: 20px;
  font-weight: 700;
  color: var(--text-primary);
  margin: 0 0 4px 0;
}

.profile-class {
  font-size: 13px;
  color: var(--text-secondary);
  margin: 0 0 12px 0;
}

.exp-bar {
  height: 16px;
  background: var(--bg-primary);
  border-radius: 8px;
  position: relative;
  overflow: hidden;
}

.exp-fill {
  height: 100%;
  background: linear-gradient(90deg, #a855f7, #d946ef);
  border-radius: 8px;
  transition: width 0.5s ease;
}

.exp-text {
  position: absolute;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -50%);
  font-size: 10px;
  font-weight: 600;
  color: white;
  text-shadow: 0 1px 2px rgba(0,0,0,0.5);
}

/* 生命魔法条 */
.vital-bars {
  display: flex;
  flex-direction: column;
  gap: 12px;
  background: var(--bg-secondary);
  border: 1px solid var(--border);
  border-radius: 12px;
  padding: 16px;
}

.vital-item {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.vital-header {
  display: flex;
  align-items: center;
  gap: 8px;
}

.vital-icon {
  font-size: 14px;
}

.vital-label {
  font-size: 13px;
  color: var(--text-secondary);
}

.vital-value {
  margin-left: auto;
  font-size: 13px;
  font-weight: 600;
  color: var(--text-primary);
}

.vital-bar-container {
  height: 12px;
  background: var(--bg-primary);
  border-radius: 6px;
  overflow: hidden;
  position: relative;
}

.vital-bar {
  height: 100%;
  border-radius: 6px;
  transition: width 0.3s ease;
  min-width: 0;
  max-width: 100%;
  position: relative;
}

.vital-bar.hp {
  background: linear-gradient(90deg, #ef4444, #f87171);
  box-shadow: 0 0 10px rgba(239, 68, 68, 0.4);
}

.vital-bar.hp::after {
  content: '';
  position: absolute;
  right: 0;
  top: 0;
  bottom: 0;
  width: 3px;
  background: rgba(255, 255, 255, 0.3);
  border-radius: 0 6px 6px 0;
}

.vital-bar.mp {
  background: linear-gradient(90deg, #3b82f6, #60a5fa);
  box-shadow: 0 0 10px rgba(59, 130, 246, 0.4);
}

.vital-bar.mp::after {
  content: '';
  position: absolute;
  right: 0;
  top: 0;
  bottom: 0;
  width: 3px;
  background: rgba(255, 255, 255, 0.3);
  border-radius: 0 6px 6px 0;
}

/* 属性面板 */
.stats-panel {
  background: var(--bg-secondary);
  border: 1px solid var(--border);
  border-radius: 12px;
  padding: 16px;
}

.panel-title {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 14px;
  font-weight: 600;
  color: var(--text-primary);
  margin: 0 0 16px 0;
  padding-bottom: 12px;
  border-bottom: 1px solid var(--border);
}

.title-icon {
  font-size: 16px;
}

.stats-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 12px;
}

@media (min-width: 500px) {
  .stats-grid {
    grid-template-columns: repeat(4, 1fr);
  }
}

.stat-item {
  display: flex;
  align-items: center;
  gap: 10px;
  background: var(--bg-card);
  border-radius: 10px;
  padding: 12px;
}

.stat-icon {
  font-size: 18px;
}

.stat-name {
  font-size: 13px;
  color: var(--text-secondary);
}

.stat-value {
  margin-left: auto;
  font-size: 16px;
  font-weight: 700;
  color: var(--text-primary);
}

.stat-value.gold {
  color: var(--warning);
}
</style>
