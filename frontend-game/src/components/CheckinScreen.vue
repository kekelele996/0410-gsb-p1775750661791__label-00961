<template>
  <div class="checkin-screen">
    <div class="checkin-header">
      <h2 class="checkin-title">📅 每日签到</h2>
      <button class="close-btn" @click="$emit('close')">✕</button>
    </div>

    <!-- 签到状态卡片 -->
    <div class="checkin-status-card">
      <div class="consecutive-days">
        <div class="days-number">{{ status.consecutive_days || 0 }}</div>
        <div class="days-label">连续签到天数</div>
      </div>
      <div class="today-status" :class="{ checked: status.has_checked_in_today }">
        <div class="status-icon">{{ status.has_checked_in_today ? '✅' : '🎁' }}</div>
        <div class="status-text">
          {{ status.has_checked_in_today ? '今日已签到' : '今日未签到' }}
        </div>
      </div>
    </div>

    <!-- 今日奖励预览 -->
    <div class="reward-preview" v-if="status.today_reward_preview">
      <div class="reward-title">🎁 {{ status.has_checked_in_today ? '今日已获得' : '今日可领取' }}</div>
      <div class="reward-items">
        <div class="reward-item gold" v-if="status.today_reward_preview.gold > 0">
          <span class="reward-icon">💰</span>
          <span class="reward-value">+{{ status.today_reward_preview.gold }}</span>
        </div>
        <div class="reward-item exp" v-if="status.today_reward_preview.exp > 0">
          <span class="reward-icon">⭐</span>
          <span class="reward-value">+{{ status.today_reward_preview.exp }}</span>
        </div>
        <div class="reward-item item" v-for="(item, index) in status.today_reward_preview.items" :key="index">
          <span class="reward-icon">📦</span>
          <span class="reward-value">{{ item.code }} x{{ item.quantity }}</span>
        </div>
      </div>
      <div class="reward-description" v-if="status.today_reward_preview.description">
        {{ status.today_reward_preview.description }}
      </div>
    </div>

    <!-- 签到按钮 -->
    <button 
      class="checkin-btn" 
      :class="{ checked: status.has_checked_in_today, loading: loading }"
      :disabled="status.has_checked_in_today || loading"
      @click="handleCheckin"
    >
      <span v-if="loading">签到中...</span>
      <span v-else-if="status.has_checked_in_today">今日已签到 ✓</span>
      <span v-else>立即签到</span>
    </button>

    <!-- 本月签到日历 -->
    <div class="calendar-section">
      <div class="calendar-header">
        <span class="month-label">{{ currentMonthLabel }}</span>
        <span class="checkin-count">已签到 {{ checkedInDays.length }} 天</span>
      </div>
      <div class="calendar">
        <div class="weekdays">
          <span v-for="day in weekdays" :key="day">{{ day }}</span>
        </div>
        <div class="days">
          <div 
            v-for="day in calendarDays" 
            :key="day.date"
            class="day-cell"
            :class="{
              'other-month': !day.isCurrentMonth,
              'today': day.isToday,
              'checked': day.isCheckedIn,
              'future': day.isFuture
            }"
          >
            <span class="day-number">{{ day.day }}</span>
            <span class="check-mark" v-if="day.isCheckedIn">✓</span>
          </div>
        </div>
      </div>
    </div>

    <!-- 连续签到奖励说明 -->
    <div class="rewards-info">
      <div class="rewards-title">📋 连续签到奖励</div>
      <div class="rewards-list">
        <div class="reward-level" :class="{ active: (status.consecutive_days || 0) >= 1 }">
          <span class="level-day">1天</span>
          <span class="level-reward">金币+100, 经验+50</span>
        </div>
        <div class="reward-level" :class="{ active: (status.consecutive_days || 0) >= 3 }">
          <span class="level-day">3天</span>
          <span class="level-reward">额外药水奖励</span>
        </div>
        <div class="reward-level" :class="{ active: (status.consecutive_days || 0) >= 7 }">
          <span class="level-day">7天</span>
          <span class="level-reward">🎉 周奖励: 金币+500</span>
        </div>
        <div class="reward-level" :class="{ active: (status.consecutive_days || 0) >= 14 }">
          <span class="level-day">14天</span>
          <span class="level-reward">🎊 半月大奖</span>
        </div>
        <div class="reward-level" :class="{ active: (status.consecutive_days || 0) >= 30 }">
          <span class="level-day">30天</span>
          <span class="level-reward">🏆 月度超级奖</span>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { gameApi } from '../api/game'

const props = defineProps({
  playerId: {
    type: Number,
    required: true
  }
})

const emit = defineEmits(['close', 'checkin-success'])

const loading = ref(false)
const status = ref({
  has_checked_in_today: false,
  consecutive_days: 0,
  today_reward_preview: null,
  monthly_checkins: [],
  current_month_days: 30,
  current_day: 1
})

const weekdays = ['日', '一', '二', '三', '四', '五', '六']

const currentMonthLabel = computed(() => {
  const now = new Date()
  return `${now.getFullYear()}年${now.getMonth() + 1}月`
})

const checkedInDays = computed(() => {
  return status.value.monthly_checkins || []
})

const calendarDays = computed(() => {
  const days = []
  const now = new Date()
  const year = now.getFullYear()
  const month = now.getMonth()
  const today = now.getDate()
  
  // 获取当月第一天是星期几
  const firstDayOfMonth = new Date(year, month, 1).getDay()
  // 获取当月天数
  const daysInMonth = new Date(year, month + 1, 0).getDate()
  // 获取上月天数
  const daysInPrevMonth = new Date(year, month, 0).getDate()
  
  // 上月的日期
  for (let i = firstDayOfMonth - 1; i >= 0; i--) {
    const day = daysInPrevMonth - i
    days.push({
      date: `${year}-${String(month).padStart(2, '0')}-${String(day).padStart(2, '0')}`,
      day: day,
      isCurrentMonth: false,
      isToday: false,
      isCheckedIn: false,
      isFuture: false
    })
  }
  
  // 当月的日期
  const checkinSet = new Set(checkedInDays.value)
  for (let day = 1; day <= daysInMonth; day++) {
    const dateStr = `${year}-${String(month + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`
    days.push({
      date: dateStr,
      day: day,
      isCurrentMonth: true,
      isToday: day === today,
      isCheckedIn: checkinSet.has(dateStr),
      isFuture: day > today
    })
  }
  
  // 下月的日期（补全到6行或5行）
  const remainingCells = 42 - days.length // 6行 x 7列 = 42
  for (let day = 1; day <= remainingCells; day++) {
    days.push({
      date: `${year}-${String(month + 2).padStart(2, '0')}-${String(day).padStart(2, '0')}`,
      day: day,
      isCurrentMonth: false,
      isToday: false,
      isCheckedIn: false,
      isFuture: false
    })
  }
  
  return days
})

async function loadCheckinStatus() {
  try {
    const result = await gameApi.getCheckinStatus(props.playerId)
    status.value = result
  } catch (e) {
    console.error('加载签到状态失败', e)
  }
}

async function handleCheckin() {
  if (status.value.has_checked_in_today || loading.value) return
  
  loading.value = true
  try {
    const result = await gameApi.doCheckin(props.playerId)
    if (result.success) {
      // 更新状态
      await loadCheckinStatus()
      // 通知父组件
      emit('checkin-success', result)
    }
  } catch (e) {
    console.error('签到失败', e)
    alert(e.message || '签到失败')
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  loadCheckinStatus()
})
</script>

<style scoped>
.checkin-screen {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
  z-index: 1000;
  overflow-y: auto;
  padding: 20px;
  color: #fff;
}

.checkin-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 20px;
}

.checkin-title {
  font-size: 20px;
  font-weight: bold;
  margin: 0;
}

.close-btn {
  width: 36px;
  height: 36px;
  border-radius: 50%;
  border: none;
  background: rgba(255, 255, 255, 0.1);
  color: #fff;
  font-size: 18px;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
}

.close-btn:hover {
  background: rgba(255, 255, 255, 0.2);
}

/* 签到状态卡片 */
.checkin-status-card {
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  border-radius: 16px;
  padding: 24px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 20px;
}

.consecutive-days {
  text-align: center;
}

.days-number {
  font-size: 48px;
  font-weight: bold;
  line-height: 1;
}

.days-label {
  font-size: 14px;
  opacity: 0.9;
  margin-top: 4px;
}

.today-status {
  text-align: center;
  padding: 12px 20px;
  background: rgba(255, 255, 255, 0.2);
  border-radius: 12px;
}

.today-status.checked {
  background: rgba(76, 175, 80, 0.3);
}

.status-icon {
  font-size: 32px;
  margin-bottom: 4px;
}

.status-text {
  font-size: 14px;
  font-weight: 500;
}

/* 奖励预览 */
.reward-preview {
  background: rgba(255, 255, 255, 0.05);
  border-radius: 12px;
  padding: 16px;
  margin-bottom: 20px;
  border: 1px solid rgba(255, 255, 255, 0.1);
}

.reward-title {
  font-size: 14px;
  font-weight: 600;
  margin-bottom: 12px;
  color: #ffd700;
}

.reward-items {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  margin-bottom: 8px;
}

.reward-item {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 8px 12px;
  background: rgba(255, 255, 255, 0.1);
  border-radius: 8px;
  font-size: 14px;
}

.reward-item.gold {
  background: rgba(255, 193, 7, 0.2);
  color: #ffc107;
}

.reward-item.exp {
  background: rgba(33, 150, 243, 0.2);
  color: #2196f3;
}

.reward-description {
  font-size: 12px;
  color: rgba(255, 255, 255, 0.6);
  margin-top: 8px;
}

/* 签到按钮 */
.checkin-btn {
  width: 100%;
  padding: 16px;
  border: none;
  border-radius: 12px;
  background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
  color: #fff;
  font-size: 18px;
  font-weight: bold;
  cursor: pointer;
  margin-bottom: 24px;
  transition: all 0.3s ease;
}

.checkin-btn:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 0 8px 20px rgba(245, 87, 108, 0.4);
}

.checkin-btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.checkin-btn.checked {
  background: linear-gradient(135deg, #4caf50 0%, #45a049 100%);
}

.checkin-btn.loading {
  background: linear-gradient(135deg, #9e9e9e 0%, #757575 100%);
}

/* 日历 */
.calendar-section {
  background: rgba(255, 255, 255, 0.03);
  border-radius: 12px;
  padding: 16px;
  margin-bottom: 20px;
}

.calendar-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 16px;
}

.month-label {
  font-size: 16px;
  font-weight: 600;
}

.checkin-count {
  font-size: 14px;
  color: rgba(255, 255, 255, 0.6);
}

.calendar {
  background: rgba(0, 0, 0, 0.2);
  border-radius: 8px;
  padding: 12px;
}

.weekdays {
  display: grid;
  grid-template-columns: repeat(7, 1fr);
  gap: 8px;
  margin-bottom: 8px;
}

.weekdays span {
  text-align: center;
  font-size: 12px;
  color: rgba(255, 255, 255, 0.5);
  padding: 8px 0;
}

.days {
  display: grid;
  grid-template-columns: repeat(7, 1fr);
  gap: 8px;
}

.day-cell {
  aspect-ratio: 1;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  border-radius: 8px;
  font-size: 14px;
  position: relative;
  background: rgba(255, 255, 255, 0.05);
}

.day-cell.other-month {
  opacity: 0.3;
}

.day-cell.today {
  background: rgba(102, 126, 234, 0.3);
  border: 1px solid #667eea;
}

.day-cell.checked {
  background: rgba(76, 175, 80, 0.3);
}

.day-cell.future {
  opacity: 0.4;
}

.check-mark {
  position: absolute;
  bottom: 2px;
  font-size: 10px;
  color: #4caf50;
}

/* 奖励说明 */
.rewards-info {
  background: rgba(255, 255, 255, 0.03);
  border-radius: 12px;
  padding: 16px;
}

.rewards-title {
  font-size: 14px;
  font-weight: 600;
  margin-bottom: 12px;
}

.rewards-list {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.reward-level {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 10px 12px;
  background: rgba(255, 255, 255, 0.05);
  border-radius: 8px;
  font-size: 13px;
  opacity: 0.6;
}

.reward-level.active {
  opacity: 1;
  background: linear-gradient(90deg, rgba(102, 126, 234, 0.3) 0%, rgba(118, 75, 162, 0.3) 100%);
  border-left: 3px solid #667eea;
}

.level-day {
  font-weight: 600;
  color: #ffd700;
}

.level-reward {
  color: rgba(255, 255, 255, 0.8);
}
</style>
