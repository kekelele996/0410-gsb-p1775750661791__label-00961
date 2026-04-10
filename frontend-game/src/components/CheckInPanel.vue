<template>
  <div class="checkin-panel">
    <div class="checkin-header">
      <h3>📅 每日签到</h3>
      <div class="checkin-status">
        <span v-if="checkInStatus?.todayChecked" class="status-checked">✅ 今日已签到</span>
        <span v-else class="status-unchecked">🔴 今日未签到</span>
        <span class="continuous-days">🔥 连续签到: {{ checkInStatus?.continuousDays || 0 }}天</span>
      </div>
    </div>

    <div class="today-reward" v-if="todayReward">
      <div class="reward-preview">
        <span class="reward-label">今日奖励</span>
        <div class="reward-item">
          <span class="reward-icon">{{ getRewardIcon(todayReward.reward_type) }}</span>
          <span class="reward-name">{{ todayReward.description }}</span>
        </div>
      </div>
      <button 
        class="checkin-btn" 
        :class="{ checked: checkInStatus?.todayChecked, loading: checkingIn }"
        :disabled="checkInStatus?.todayChecked || checkingIn"
        @click="handleCheckIn"
      >
        {{ checkingIn ? '签到中...' : checkInStatus?.todayChecked ? '已签到' : '立即签到' }}
      </button>
    </div>

    <div class="calendar-container">
      <div class="calendar-header">
        <span class="calendar-title">{{ currentMonth }}月签到日历</span>
      </div>
      <div class="calendar-weekdays">
        <span v-for="day in ['日', '一', '二', '三', '四', '五', '六']" :key="day" class="weekday">{{ day }}</span>
      </div>
      <div class="calendar-days">
        <div 
          v-for="(day, index) in calendarDays" 
          :key="index"
          class="calendar-day"
          :class="{ 
            empty: !day.day, 
            checked: day.checked,
            today: day.isToday,
            future: day.isFuture
          }"
          v-if="day.day"
        >
          <span class="day-number">{{ day.day }}</span>
          <span v-if="day.reward" class="day-reward" :title="day.reward.description">
            {{ getRewardIcon(day.reward.reward_type) }}
          </span>
          <span v-if="day.checked" class="check-mark">✓</span>
        </div>
        <div v-else class="calendar-day empty"></div>
      </div>
    </div>

    <div v-if="rewardMessage" class="reward-message" :class="rewardMessage.type">
      {{ rewardMessage.text }}
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, computed } from 'vue'
import { gameApi } from '../api/game.js'

const props = defineProps({
  playerId: {
    type: Number,
    required: true
  }
})

const checkInStatus = ref(null)
const todayReward = ref(null)
const calendarDays = ref([])
const checkingIn = ref(false)
const rewardMessage = ref(null)

const currentMonth = computed(() => {
  return new Date().getMonth() + 1
})

const getRewardIcon = (type) => {
  const icons = {
    gold: '🪙',
    exp: '⭐',
    item: '🎁'
  }
  return icons[type] || '🎁'
}

const loadCheckInData = async () => {
  try {
    const [statusRes, calendarRes] = await Promise.all([
      gameApi.getCheckInStatus(props.playerId),
      gameApi.getCheckInCalendar(props.playerId)
    ])
    
    checkInStatus.value = statusRes.data
    todayReward.value = statusRes.data.todayReward
    calendarDays.value = calendarRes.data.days
  } catch (err) {
    console.error('加载签到数据失败:', err)
  }
}

const handleCheckIn = async () => {
  if (checkingIn.value || checkInStatus.value?.todayChecked) return
  
  checkingIn.value = true
  rewardMessage.value = null
  
  try {
    const result = await gameApi.doCheckIn(props.playerId)
    
    checkInStatus.value.todayChecked = true
    checkInStatus.value.continuousDays = result.data.continuousDays
    
    const today = new Date().getDate()
    const todayDay = calendarDays.value.find(d => d.day === today)
    if (todayDay) {
      todayDay.checked = true
    }
    
    const reward = result.data.reward
    let rewardText = ''
    if (reward.reward_type === 'gold') {
      rewardText = `获得 ${reward.reward_amount} 金币！`
    } else if (reward.reward_type === 'exp') {
      rewardText = `获得 ${reward.reward_amount} 经验！`
    } else if (reward.reward_type === 'item') {
      rewardText = `获得物品: ${reward.description}！`
    }
    
    rewardMessage.value = {
      type: 'success',
      text: `🎉 签到成功！${rewardText}`
    }
  } catch (err) {
    rewardMessage.value = {
      type: 'error',
      text: err.message || '签到失败，请重试'
    }
  } finally {
    checkingIn.value = false
  }
}

onMounted(() => {
  loadCheckInData()
})
</script>

<style scoped>
.checkin-panel {
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  border-radius: 12px;
  padding: 16px;
  color: white;
  box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
}

.checkin-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 16px;
  flex-wrap: wrap;
  gap: 8px;
}

.checkin-header h3 {
  margin: 0;
  font-size: 18px;
  font-weight: 600;
}

.checkin-status {
  display: flex;
  gap: 12px;
  font-size: 13px;
}

.status-checked {
  color: #a8e6cf;
  font-weight: 500;
}

.status-unchecked {
  color: #ffd3b6;
  font-weight: 500;
}

.continuous-days {
  color: #ffeaa7;
  font-weight: 500;
}

.today-reward {
  background: rgba(255, 255, 255, 0.15);
  border-radius: 8px;
  padding: 12px 16px;
  margin-bottom: 16px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
}

.reward-preview {
  flex: 1;
}

.reward-label {
  font-size: 12px;
  opacity: 0.9;
  display: block;
  margin-bottom: 4px;
}

.reward-item {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 14px;
  font-weight: 500;
}

.reward-icon {
  font-size: 20px;
}

.checkin-btn {
  background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
  border: none;
  border-radius: 20px;
  padding: 10px 24px;
  color: white;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
  white-space: nowrap;
}

.checkin-btn:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(245, 87, 108, 0.4);
}

.checkin-btn.checked {
  background: rgba(255, 255, 255, 0.3);
  cursor: not-allowed;
}

.checkin-btn.loading {
  opacity: 0.7;
  cursor: wait;
}

.calendar-container {
  background: rgba(255, 255, 255, 0.1);
  border-radius: 8px;
  padding: 12px;
}

.calendar-header {
  text-align: center;
  margin-bottom: 12px;
}

.calendar-title {
  font-size: 14px;
  font-weight: 500;
}

.calendar-weekdays {
  display: grid;
  grid-template-columns: repeat(7, 1fr);
  gap: 4px;
  margin-bottom: 8px;
}

.weekday {
  text-align: center;
  font-size: 12px;
  opacity: 0.8;
  padding: 4px;
}

.calendar-days {
  display: grid;
  grid-template-columns: repeat(7, 1fr);
  gap: 4px;
}

.calendar-day {
  aspect-ratio: 1;
  background: rgba(255, 255, 255, 0.15);
  border-radius: 6px;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  font-size: 12px;
  position: relative;
  cursor: pointer;
  transition: all 0.2s ease;
  min-height: 40px;
}

.calendar-day:hover:not(.future):not(.empty) {
  background: rgba(255, 255, 255, 0.25);
}

.calendar-day.empty {
  background: transparent;
  pointer-events: none;
}

.calendar-day.checked {
  background: linear-gradient(135deg, #a8e6cf 0%, #88d8b0 100%);
  color: #2d6a4f;
}

.calendar-day.today {
  border: 2px solid #ffeaa7;
}

.calendar-day.future {
  opacity: 0.5;
  cursor: not-allowed;
}

.day-number {
  font-weight: 500;
}

.day-reward {
  font-size: 10px;
  margin-top: 2px;
}

.check-mark {
  position: absolute;
  top: 2px;
  right: 4px;
  font-size: 10px;
  font-weight: bold;
}

.reward-message {
  margin-top: 12px;
  padding: 10px 16px;
  border-radius: 6px;
  font-size: 14px;
  text-align: center;
  animation: fadeIn 0.3s ease;
}

.reward-message.success {
  background: rgba(168, 230, 207, 0.3);
  color: #a8e6cf;
}

.reward-message.error {
  background: rgba(255, 107, 107, 0.3);
  color: #ff6b6b;
}

@keyframes fadeIn {
  from {
    opacity: 0;
    transform: translateY(-10px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

@media (max-width: 480px) {
  .checkin-header {
    flex-direction: column;
    align-items: flex-start;
  }
  
  .today-reward {
    flex-direction: column;
    align-items: stretch;
  }
  
  .checkin-btn {
    align-self: center;
  }
}
</style>