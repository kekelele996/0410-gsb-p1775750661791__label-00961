<template>
  <div class="battle-screen">
    <!-- 战斗双方 -->
    <div class="battle-arena">
      <!-- 玩家 -->
      <div class="combatant player-side">
        <div class="combatant-avatar">
          <span class="avatar-emoji">⚔️</span>
        </div>
        <div class="combatant-info">
          <div class="combatant-name">{{ player.nickname || player.username }}</div>
          <div class="hp-bar-wrapper">
            <div class="hp-bar-bg">
              <div class="hp-bar-fill player" :style="{ width: playerHpPercent + '%' }"></div>
            </div>
            <span class="hp-text">{{ playerAttrs.hp }}/{{ playerAttrs.max_hp }}</span>
          </div>
        </div>
      </div>

      <!-- VS -->
      <div class="vs-badge">
        <span class="vs-icon">⚡</span>
        <span class="vs-text">VS</span>
      </div>

      <!-- 敌人 -->
      <div class="combatant enemy-side">
        <div class="combatant-avatar enemy">
          <span class="avatar-emoji">👹</span>
        </div>
        <div class="combatant-info">
          <div class="combatant-name enemy-name">{{ enemy.name }}</div>
          <div class="hp-bar-wrapper">
            <div class="hp-bar-bg">
              <div class="hp-bar-fill enemy" :style="{ width: enemyHpPercent + '%' }"></div>
            </div>
            <span class="hp-text">{{ enemyAttrs.hp }}/{{ enemyAttrs.max_hp }}</span>
          </div>
        </div>
      </div>
    </div>

    <!-- 战斗日志 -->
    <div class="battle-log-container">
      <div class="log-header">
        <span class="log-icon">📜</span>
        <span>战斗记录</span>
      </div>
      <div class="battle-log" ref="logRef">
        <p v-for="(msg, i) in log" :key="i" :class="['log-entry', getLogClass(msg)]">
          <span class="log-dot"></span>
          {{ msg }}
        </p>
      </div>
    </div>

    <!-- 技能列表 -->
    <div class="skills-section">
      <div class="skills-header">
        <span class="skills-icon">✨</span>
        <span>技能</span>
      </div>
      <div class="skill-grid">
        <button 
          v-for="skill in skills" 
          :key="skill.code"
          class="skill-card"
          :class="{ disabled: !canUseSkill(skill) }"
          :disabled="!canUseSkill(skill)"
          @click="$emit('use-skill', skill.code)"
        >
          <div class="skill-icon">{{ getSkillIcon(skill) }}</div>
          <div class="skill-info">
            <div class="skill-name">{{ skill.name }}</div>
            <div class="skill-cost" v-if="skill.cost_formula && skill.cost_formula !== '0'">
              {{ skill.cost_formula }} {{ skill.cost_target || 'MP' }}
            </div>
          </div>
        </button>
      </div>
    </div>

    <!-- 逃跑按钮 -->
    <button class="flee-btn" @click="$emit('flee')">
      <span class="flee-icon">🏃</span>
      <span>逃跑</span>
    </button>
  </div>
</template>

<script setup>
import { computed, ref, watch, nextTick } from 'vue'

const props = defineProps({
  player: Object,
  enemy: Object,
  skills: Array,
  log: Array
})

defineEmits(['use-skill', 'flee'])

const logRef = ref(null)

const playerAttrs = computed(() => props.player?.attributes || {})
const enemyAttrs = computed(() => props.enemy?.attributes || {})

const playerHpPercent = computed(() => {
  const hp = playerAttrs.value.hp || 0
  const maxHp = playerAttrs.value.max_hp || 100
  return Math.round((hp / maxHp) * 100)
})

const enemyHpPercent = computed(() => {
  const hp = enemyAttrs.value.hp || 0
  const maxHp = enemyAttrs.value.max_hp || 100
  return Math.round((hp / maxHp) * 100)
})

function canUseSkill(skill) {
  if (!skill.cost_formula || skill.cost_formula === '0') return true
  const costTarget = skill.cost_target || 'mp'
  const cost = parseInt(skill.cost_formula) || 0
  return (playerAttrs.value[costTarget] || 0) >= cost
}

function getLogClass(msg) {
  if (msg.includes('伤害')) return 'damage'
  if (msg.includes('恢复') || msg.includes('治疗')) return 'heal'
  return 'info'
}

function getSkillIcon(skill) {
  if (skill.name.includes('攻击')) return '⚔️'
  if (skill.name.includes('治疗') || skill.name.includes('恢复')) return '💚'
  if (skill.name.includes('火')) return '🔥'
  if (skill.name.includes('冰')) return '❄️'
  if (skill.name.includes('雷')) return '⚡'
  return '✨'
}

// 自动滚动到最新日志
watch(() => props.log?.length, () => {
  nextTick(() => {
    if (logRef.value) {
      logRef.value.scrollTop = logRef.value.scrollHeight
    }
  })
})
</script>

<style scoped>
.battle-screen {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

/* 战斗区域 */
.battle-arena {
  background: linear-gradient(180deg, var(--bg-card) 0%, var(--bg-secondary) 100%);
  border: 1px solid var(--border);
  border-radius: 16px;
  padding: 20px 16px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  position: relative;
}

.combatant {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 10px;
  flex: 1;
}

.combatant-avatar {
  width: 56px;
  height: 56px;
  background: linear-gradient(135deg, var(--info) 0%, #3b82f6 100%);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 4px 15px rgba(59, 130, 246, 0.3);
  animation: pulse 2s ease-in-out infinite;
}

.combatant-avatar.enemy {
  background: linear-gradient(135deg, var(--accent) 0%, #dc2626 100%);
  box-shadow: 0 4px 15px rgba(233, 69, 96, 0.3);
}

@keyframes pulse {
  0%, 100% { transform: scale(1); }
  50% { transform: scale(1.05); }
}

.avatar-emoji {
  font-size: 26px;
}

.combatant-info {
  text-align: center;
  width: 100%;
  max-width: 120px;
}

.combatant-name {
  font-size: 13px;
  font-weight: 600;
  color: var(--text-primary);
  margin-bottom: 6px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.enemy-name {
  color: var(--accent-light);
}

.hp-bar-wrapper {
  position: relative;
}

.hp-bar-bg {
  height: 10px;
  background: var(--bg-primary);
  border-radius: 5px;
  overflow: hidden;
}

.hp-bar-fill {
  height: 100%;
  border-radius: 5px;
  transition: width 0.3s ease;
}

.hp-bar-fill.player {
  background: linear-gradient(90deg, #22c55e, #4ade80);
}

.hp-bar-fill.enemy {
  background: linear-gradient(90deg, #ef4444, #f87171);
}

.hp-text {
  font-size: 10px;
  color: var(--text-secondary);
  display: block;
  margin-top: 4px;
}

/* VS 徽章 */
.vs-badge {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 2px;
  padding: 0 8px;
}

.vs-icon {
  font-size: 20px;
  animation: flash 1.5s ease-in-out infinite;
}

@keyframes flash {
  0%, 100% { opacity: 1; }
  50% { opacity: 0.5; }
}

.vs-text {
  font-size: 12px;
  font-weight: 800;
  color: var(--warning);
  letter-spacing: 1px;
}

/* 战斗日志 */
.battle-log-container {
  background: var(--bg-secondary);
  border: 1px solid var(--border);
  border-radius: 12px;
  overflow: hidden;
}

.log-header {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 10px 14px;
  background: var(--bg-card);
  font-size: 13px;
  font-weight: 600;
  color: var(--text-secondary);
  border-bottom: 1px solid var(--border);
}

.log-icon {
  font-size: 14px;
}

.battle-log {
  max-height: 120px;
  min-height: 120px;
  overflow-y: auto;
  padding: 10px 14px;
}

.log-entry {
  display: flex;
  align-items: flex-start;
  gap: 8px;
  font-size: 13px;
  color: var(--text-secondary);
  margin: 6px 0;
  line-height: 1.4;
}

.log-dot {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: var(--border);
  margin-top: 6px;
  flex-shrink: 0;
}

.log-entry.damage .log-dot { background: var(--accent); }
.log-entry.heal .log-dot { background: var(--success); }
.log-entry.info .log-dot { background: var(--info); }

.log-entry.damage { color: var(--accent-light); }
.log-entry.heal { color: var(--success); }

/* 技能区域 */
.skills-section {
  background: var(--bg-secondary);
  border: 1px solid var(--border);
  border-radius: 12px;
  overflow: hidden;
}

.skills-header {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 10px 14px;
  background: var(--bg-card);
  font-size: 13px;
  font-weight: 600;
  color: var(--text-secondary);
  border-bottom: 1px solid var(--border);
}

.skills-icon {
  font-size: 14px;
}

.skill-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 8px;
  padding: 12px;
}

@media (min-width: 500px) {
  .skill-grid {
    grid-template-columns: repeat(3, 1fr);
  }
}

@media (min-width: 700px) {
  .skill-grid {
    grid-template-columns: repeat(4, 1fr);
  }
}

.skill-card {
  display: flex;
  align-items: center;
  gap: 10px;
  background: var(--bg-card);
  border: 1px solid var(--border);
  border-radius: 10px;
  padding: 12px;
  cursor: pointer;
  transition: all 0.2s ease;
  text-align: left;
}

.skill-card:hover:not(.disabled) {
  border-color: var(--accent);
  background: rgba(233, 69, 96, 0.1);
  transform: translateY(-1px);
}

.skill-card:active:not(.disabled) {
  transform: translateY(0);
}

.skill-card.disabled {
  opacity: 0.4;
  cursor: not-allowed;
}

.skill-icon {
  width: 36px;
  height: 36px;
  background: var(--bg-secondary);
  border-radius: 8px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 18px;
  flex-shrink: 0;
}

.skill-info {
  flex: 1;
  min-width: 0;
}

.skill-name {
  font-size: 13px;
  font-weight: 600;
  color: var(--text-primary);
}

.skill-cost {
  font-size: 11px;
  color: var(--info);
  margin-top: 2px;
}

/* 逃跑按钮 */
.flee-btn {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  background: var(--bg-card);
  border: 1px solid var(--border);
  border-radius: 10px;
  padding: 14px;
  color: var(--text-secondary);
  font-size: 14px;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.2s ease;
}

.flee-btn:hover {
  background: var(--bg-secondary);
  color: var(--text-primary);
  border-color: var(--text-secondary);
}

.flee-icon {
  font-size: 16px;
}
</style>
