<template>
  <div class="quest-overlay" @click.self="$emit('close')">
    <div class="quest-dialog">
      <!-- 头部 -->
      <div class="quest-header">
        <div class="quest-banner">
          <span class="quest-icon">📜</span>
          <div class="quest-info">
            <h2 class="quest-title">任务</h2>
            <span class="quest-tag">{{ npcName }}</span>
          </div>
        </div>
        <button class="close-btn" @click="$emit('close')">✕</button>
      </div>

      <!-- 标签切换 -->
      <div class="tab-bar">
        <button 
          class="tab-btn" 
          :class="{ active: activeTab === 'available' }"
          @click="activeTab = 'available'"
        >
          <span>📋</span> 可接取 ({{ available.length }})
        </button>
        <button 
          class="tab-btn" 
          :class="{ active: activeTab === 'active' }"
          @click="activeTab = 'active'"
        >
          <span>⏳</span> 进行中 ({{ active.length }})
        </button>
      </div>

      <!-- 任务列表 -->
      <div class="quest-container">
        <!-- 可接取任务 -->
        <div v-if="activeTab === 'available'" class="quest-list">
          <div v-if="available.length === 0" class="empty-state">
            <span class="empty-icon">📭</span>
            <p>暂无可接取的任务</p>
          </div>
          <div 
            v-for="quest in available" 
            :key="quest.id"
            class="quest-card"
            @click="selectQuest(quest, 'accept')"
          >
            <div class="quest-type" :class="quest.type">{{ getQuestTypeLabel(quest.type) }}</div>
            <div class="quest-content">
              <div class="quest-name">{{ quest.name }}</div>
              <div class="quest-desc">{{ quest.description }}</div>
              <div class="quest-rewards">
                <span v-if="quest.rewards.exp" class="reward-item exp">
                  <span>✨</span> {{ quest.rewards.exp }} 经验
                </span>
                <span v-if="quest.rewards.gold" class="reward-item gold">
                  <span>💰</span> {{ quest.rewards.gold }} 金币
                </span>
              </div>
            </div>
            <div class="quest-action">
              <span class="action-icon">→</span>
            </div>
          </div>
        </div>

        <!-- 进行中任务 -->
        <div v-else class="quest-list">
          <div v-if="active.length === 0" class="empty-state">
            <span class="empty-icon">📝</span>
            <p>没有进行中的任务</p>
            <p class="empty-hint">去找NPC接取任务吧！</p>
          </div>
          <div 
            v-for="quest in active" 
            :key="quest.id"
            class="quest-card"
            :class="{ completable: quest.can_complete }"
            @click="selectQuest(quest, 'complete')"
          >
            <div class="quest-type" :class="quest.type">{{ getQuestTypeLabel(quest.type) }}</div>
            <div class="quest-content">
              <div class="quest-name">{{ quest.name }}</div>
              <div class="quest-desc">{{ quest.description }}</div>
              
              <!-- 任务进度详情 -->
              <div class="quest-progress-detail">
                <!-- 击杀任务进度 -->
                <div v-if="quest.conditions.kill" class="progress-item">
                  <span class="progress-icon">⚔️</span>
                  <span class="progress-text">击杀目标</span>
                  <div class="progress-bar-wrap">
                    <div class="progress-bar" :style="{ width: getKillProgress(quest) + '%' }"></div>
                  </div>
                  <span class="progress-num">{{ quest.progress?.kill?.[quest.conditions.kill.target] || 0 }}/{{ quest.conditions.kill.count }}</span>
                </div>
                
                <!-- 对话任务进度 -->
                <div v-if="quest.conditions.talk" class="progress-item">
                  <span class="progress-icon">💬</span>
                  <span class="progress-text">与NPC交谈</span>
                  <div class="progress-bar-wrap">
                    <div class="progress-bar" :style="{ width: getTalkProgress(quest) + '%' }"></div>
                  </div>
                  <span class="progress-num">{{ (quest.progress?.talked || []).length }}/{{ quest.conditions.talk.length }}</span>
                </div>
                
                <!-- 探索任务进度 -->
                <div v-if="quest.conditions.explore" class="progress-item">
                  <span class="progress-icon">🗺️</span>
                  <span class="progress-text">探索区域</span>
                  <span class="progress-status" :class="{ done: quest.progress?.explored?.includes(quest.conditions.explore.map) }">
                    {{ quest.progress?.explored?.includes(quest.conditions.explore.map) ? '✅ 已完成' : '❌ 未完成' }}
                  </span>
                </div>
              </div>
              
              <!-- 任务状态提示 -->
              <div class="quest-status-box" :class="{ complete: quest.can_complete }">
                <template v-if="quest.can_complete">
                  <span class="status-icon">🎉</span>
                  <span class="status-text">任务完成！点击领取奖励</span>
                </template>
                <template v-else>
                  <span class="status-icon">⏳</span>
                  <span class="status-text">{{ getQuestHint(quest) }}</span>
                </template>
              </div>
            </div>
            <div class="quest-action" v-if="quest.can_complete">
              <span class="action-icon complete">✓</span>
            </div>
          </div>
        </div>
      </div>

      <!-- 任务详情对话框 -->
      <div v-if="selectedQuest" class="confirm-overlay" @click.self="selectedQuest = null">
        <div class="confirm-dialog">
          <div class="confirm-header">
            <div class="confirm-type" :class="selectedQuest.type">
              {{ getQuestTypeLabel(selectedQuest.type) }}
            </div>
            <h3>{{ selectedQuest.name }}</h3>
          </div>
          
          <div class="confirm-body">
            <p class="confirm-desc">{{ selectedQuest.description }}</p>
            
            <div class="confirm-section">
              <h4>任务目标</h4>
              <div class="objective-list">
                <div v-if="selectedQuest.conditions.kill" class="objective-item">
                  <span class="obj-icon">⚔️</span>
                  <span>击杀指定怪物 {{ selectedQuest.conditions.kill.count }} 只</span>
                </div>
                <div v-if="selectedQuest.conditions.explore" class="objective-item">
                  <span class="obj-icon">🗺️</span>
                  <span>探索指定区域</span>
                </div>
                <div v-if="selectedQuest.conditions.talk" class="objective-item">
                  <span class="obj-icon">💬</span>
                  <span>与 {{ selectedQuest.conditions.talk.length }} 位NPC交谈</span>
                </div>
              </div>
            </div>
            
            <div class="confirm-section">
              <h4>任务奖励</h4>
              <div class="reward-list">
                <div v-if="selectedQuest.rewards.exp" class="reward-row">
                  <span class="reward-icon">✨</span>
                  <span class="reward-name">经验值</span>
                  <span class="reward-value">+{{ selectedQuest.rewards.exp }}</span>
                </div>
                <div v-if="selectedQuest.rewards.gold" class="reward-row">
                  <span class="reward-icon">💰</span>
                  <span class="reward-name">金币</span>
                  <span class="reward-value">+{{ selectedQuest.rewards.gold }}</span>
                </div>
                <div v-for="item in selectedQuest.rewards.items || []" :key="item.code" class="reward-row">
                  <span class="reward-icon">📦</span>
                  <span class="reward-name">{{ item.name }}</span>
                  <span class="reward-value">x{{ item.quantity }}</span>
                </div>
              </div>
            </div>
          </div>
          
          <div class="confirm-footer">
            <button class="cancel-btn" @click="selectedQuest = null">取消</button>
            <button 
              class="confirm-btn"
              :class="actionType"
              :disabled="actionType === 'complete' && !selectedQuest.can_complete"
              @click="confirmAction"
            >
              {{ actionType === 'accept' ? '接受任务' : '交付任务' }}
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'

const props = defineProps({
  npcName: String,
  available: Array,
  active: Array,
  completed: Array
})

const emit = defineEmits(['close', 'accept', 'complete'])

const activeTab = ref('available')
const selectedQuest = ref(null)
const actionType = ref('accept')

function selectQuest(quest, type) {
  selectedQuest.value = quest
  actionType.value = type
}

function confirmAction() {
  if (actionType.value === 'accept') {
    emit('accept', selectedQuest.value.id)
  } else if (selectedQuest.value.can_complete) {
    emit('complete', selectedQuest.value.id)
  }
  selectedQuest.value = null
}

function getQuestTypeLabel(type) {
  const labels = {
    main: '主线',
    side: '支线',
    daily: '日常'
  }
  return labels[type] || '任务'
}

// 计算击杀进度百分比
function getKillProgress(quest) {
  if (!quest.conditions?.kill) return 0
  const current = quest.progress?.kill?.[quest.conditions.kill.target] || 0
  const total = quest.conditions.kill.count
  return Math.min(100, Math.round((current / total) * 100))
}

// 计算对话进度百分比
function getTalkProgress(quest) {
  if (!quest.conditions?.talk) return 0
  const current = (quest.progress?.talked || []).length
  const total = quest.conditions.talk.length
  return Math.min(100, Math.round((current / total) * 100))
}

// 获取任务提示文字
function getQuestHint(quest) {
  const hints = []
  
  if (quest.conditions?.kill) {
    const current = quest.progress?.kill?.[quest.conditions.kill.target] || 0
    const total = quest.conditions.kill.count
    if (current < total) {
      hints.push(`还需击杀 ${total - current} 个目标`)
    }
  }
  
  if (quest.conditions?.talk) {
    const talked = quest.progress?.talked || []
    const remaining = quest.conditions.talk.length - talked.length
    if (remaining > 0) {
      hints.push(`还需与 ${remaining} 位NPC交谈`)
    }
  }
  
  if (quest.conditions?.explore) {
    const explored = quest.progress?.explored || []
    if (!explored.includes(quest.conditions.explore.map)) {
      hints.push('前往目标区域探索')
    }
  }
  
  return hints.length > 0 ? hints.join('，') : '继续完成任务目标'
}
</script>

<style scoped>
.quest-overlay {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0, 0, 0, 0.85);
  backdrop-filter: blur(8px);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 200;
  padding: 16px;
}

.quest-dialog {
  background: var(--bg-secondary);
  border: 1px solid var(--border);
  border-radius: 20px;
  width: 100%;
  max-width: 420px;
  max-height: 85vh;
  display: flex;
  flex-direction: column;
  overflow: hidden;
  animation: questIn 0.3s ease;
}

@keyframes questIn {
  from { opacity: 0; transform: scale(0.95) translateY(20px); }
  to { opacity: 1; transform: scale(1) translateY(0); }
}

.quest-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 16px;
  background: linear-gradient(135deg, rgba(251, 191, 36, 0.2) 0%, rgba(245, 158, 11, 0.2) 100%);
  border-bottom: 1px solid var(--border);
}

.quest-banner {
  display: flex;
  align-items: center;
  gap: 12px;
}

.quest-icon { font-size: 36px; }
.quest-title { font-size: 18px; font-weight: 700; color: var(--text-primary); margin: 0; }
.quest-tag { font-size: 11px; background: var(--warning); color: #000; padding: 2px 8px; border-radius: 10px; }

.close-btn {
  width: 36px;
  height: 36px;
  background: rgba(0, 0, 0, 0.3);
  border: none;
  border-radius: 50%;
  color: white;
  font-size: 16px;
  cursor: pointer;
}

.tab-bar {
  display: flex;
  padding: 12px 16px;
  gap: 10px;
  border-bottom: 1px solid var(--border);
}

.tab-btn {
  flex: 1;
  padding: 10px;
  background: var(--bg-card);
  border: 1px solid var(--border);
  border-radius: 10px;
  color: var(--text-secondary);
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
}

.tab-btn.active {
  background: var(--warning);
  border-color: var(--warning);
  color: #000;
}

.quest-container {
  flex: 1;
  overflow-y: auto;
  padding: 12px;
}

.quest-list {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.empty-state {
  text-align: center;
  padding: 40px 20px;
  color: var(--text-secondary);
}

.empty-icon { font-size: 48px; opacity: 0.5; }

.quest-card {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding: 14px;
  background: var(--bg-card);
  border: 1px solid var(--border);
  border-radius: 12px;
  cursor: pointer;
  transition: all 0.2s;
}

.quest-card:hover {
  border-color: var(--warning);
  transform: translateX(4px);
}

.quest-card.completable {
  border-color: var(--success);
  background: rgba(34, 197, 94, 0.1);
}

.quest-type {
  padding: 4px 8px;
  border-radius: 6px;
  font-size: 11px;
  font-weight: 700;
  flex-shrink: 0;
}

.quest-type.main { background: var(--accent); color: white; }
.quest-type.side { background: var(--info); color: white; }
.quest-type.daily { background: var(--success); color: white; }

.quest-content { flex: 1; min-width: 0; }
.quest-name { font-size: 15px; font-weight: 600; color: var(--text-primary); margin-bottom: 4px; }
.quest-desc { font-size: 12px; color: var(--text-secondary); line-height: 1.4; margin-bottom: 8px; }

.quest-rewards {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
}

.reward-item {
  font-size: 12px;
  padding: 2px 8px;
  border-radius: 4px;
  display: flex;
  align-items: center;
  gap: 4px;
}

.reward-item.exp { background: rgba(139, 92, 246, 0.2); color: #a78bfa; }
.reward-item.gold { background: rgba(251, 191, 36, 0.2); color: var(--warning); }

.quest-progress {
  font-size: 12px;
  color: var(--text-secondary);
  margin-bottom: 6px;
}

.progress-value { color: var(--info); font-weight: 600; }

.quest-status {
  font-size: 12px;
  color: var(--text-secondary);
}

.quest-status.complete { color: var(--success); font-weight: 600; }

.quest-action {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 32px;
  height: 32px;
  background: var(--bg-secondary);
  border-radius: 8px;
  flex-shrink: 0;
}

.action-icon { font-size: 16px; color: var(--text-secondary); }
.action-icon.complete { color: var(--success); font-size: 20px; }

/* 确认对话框 */
.confirm-overlay {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0, 0, 0, 0.7);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 20px;
}

.confirm-dialog {
  background: var(--bg-secondary);
  border: 1px solid var(--border);
  border-radius: 16px;
  width: 100%;
  max-width: 340px;
}

.confirm-header {
  padding: 16px;
  border-bottom: 1px solid var(--border);
  text-align: center;
}

.confirm-type {
  display: inline-block;
  padding: 4px 12px;
  border-radius: 6px;
  font-size: 11px;
  font-weight: 700;
  margin-bottom: 8px;
}

.confirm-type.main { background: var(--accent); color: white; }
.confirm-type.side { background: var(--info); color: white; }
.confirm-type.daily { background: var(--success); color: white; }

.confirm-header h3 { font-size: 18px; margin: 0; color: var(--text-primary); }

.confirm-body { padding: 16px; }
.confirm-desc { font-size: 13px; color: var(--text-secondary); line-height: 1.5; margin: 0 0 16px; }

.confirm-section { margin-bottom: 16px; }
.confirm-section h4 { font-size: 13px; color: var(--text-secondary); margin: 0 0 8px; }

.objective-list, .reward-list {
  background: var(--bg-card);
  border-radius: 10px;
  padding: 10px;
}

.objective-item {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 13px;
  color: var(--text-primary);
  padding: 6px 0;
}

.obj-icon { font-size: 16px; }

.reward-row {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 6px 0;
  font-size: 13px;
}

.reward-icon { font-size: 16px; }
.reward-name { flex: 1; color: var(--text-primary); }
.reward-value { color: var(--success); font-weight: 600; }

.confirm-footer {
  display: flex;
  gap: 10px;
  padding: 16px;
  border-top: 1px solid var(--border);
}

.cancel-btn, .confirm-btn {
  flex: 1;
  padding: 12px;
  border: none;
  border-radius: 10px;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
}

.cancel-btn { background: var(--bg-card); color: var(--text-primary); }
.confirm-btn.accept { background: var(--warning); color: #000; }
.confirm-btn.complete { background: var(--success); color: white; }
.confirm-btn:disabled { opacity: 0.5; cursor: not-allowed; }

/* 任务进度详情样式 */
.quest-progress-detail {
  margin: 10px 0;
  padding: 10px;
  background: rgba(0, 0, 0, 0.2);
  border-radius: 8px;
}

.progress-item {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 6px 0;
  font-size: 12px;
}

.progress-item:not(:last-child) {
  border-bottom: 1px solid rgba(255, 255, 255, 0.1);
  padding-bottom: 8px;
  margin-bottom: 4px;
}

.progress-icon {
  font-size: 14px;
  flex-shrink: 0;
}

.progress-text {
  color: var(--text-secondary);
  flex-shrink: 0;
  min-width: 60px;
}

.progress-bar-wrap {
  flex: 1;
  height: 8px;
  background: rgba(0, 0, 0, 0.3);
  border-radius: 4px;
  overflow: hidden;
  min-width: 60px;
}

.progress-bar {
  height: 100%;
  background: linear-gradient(90deg, var(--info), var(--success));
  border-radius: 4px;
  transition: width 0.3s ease;
}

.progress-num {
  font-size: 11px;
  color: var(--info);
  font-weight: 600;
  flex-shrink: 0;
  min-width: 36px;
  text-align: right;
}

.progress-status {
  font-size: 11px;
  color: var(--text-secondary);
  padding: 2px 6px;
  border-radius: 4px;
  background: rgba(239, 68, 68, 0.2);
}

.progress-status.done {
  color: var(--success);
  background: rgba(34, 197, 94, 0.2);
}

/* 任务状态提示框 */
.quest-status-box {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 10px 12px;
  margin-top: 10px;
  background: rgba(251, 191, 36, 0.15);
  border: 1px solid rgba(251, 191, 36, 0.3);
  border-radius: 8px;
  font-size: 12px;
}

.quest-status-box.complete {
  background: rgba(34, 197, 94, 0.15);
  border-color: rgba(34, 197, 94, 0.3);
}

.quest-status-box .status-icon {
  font-size: 16px;
}

.quest-status-box .status-text {
  color: var(--text-primary);
  font-weight: 500;
}

.quest-status-box.complete .status-text {
  color: var(--success);
}

/* 空状态提示 */
.empty-hint {
  font-size: 12px;
  color: var(--text-secondary);
  opacity: 0.7;
  margin-top: 8px;
}
</style>
