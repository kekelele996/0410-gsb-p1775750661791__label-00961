<template>
  <div class="checkin-screen">
    <div class="checkin-header">
      <h2>📅 每日签到</h2>
      <p class="checkin-subtitle">连续签到，奖励更丰厚！</p>
    </div>

    <div class="today-reward-card">
      <div class="reward-icon">🎁</div>
      <div class="reward-content">
        <div class="reward-title">今日奖励</div>
        <div class="reward-items" v-if="todayStatus.todayReward">
          <span v-if="todayStatus.todayReward.gold" class="reward-item">
            💰 {{ todayStatus.todayReward.gold }} 金币
          </span>
          <span v-if="todayStatus.todayReward.exp" class="reward-item">
            ✨ {{ todayStatus.todayReward.exp }} 经验
          </span>
          <span v-if="todayStatus.todayReward.items?.length" class="reward-item" v-for="item in todayStatus.todayReward.items" :key="item.code">
            📦 {{ item.name }} x{{ item.quantity }}
          </span>
        </div>
        <div v-if="todayStatus.consecutiveDays > 1" class="consecutive-badge">
          🔥 连续签到 {{ todayStatus.consecutiveDays }} 天
        </div>
      </div>
      <button 
        v-if="!todayStatus.checkedInToday" 
        class="checkin-btn primary"
        @click="handleCheckIn"
        :disabled="checkingIn"
      >
        {{ checkingIn ? '签到中...' : '立即签到' }}
      </button>
      <div v-else class="checked-in-badge">✅ 今日已签到</div>
    </div>

    <div class="calendar-container">
      <div class="calendar-header">
        <button class="calendar-nav" @click="changeMonth(-1)">‹</button>
        <span class="calendar-title">{{ currentYear }}年{{ currentMonth }}月</span>
        <button class="calendar-nav" @click="changeMonth(1)">›</button>
      </div>
      <div class="calendar-weekdays">
        <div v-for="day in ['日', '一', '二', '三', '四', '五', '六']" :key="day" class="weekday">
          {{ day }}
        </div>
      </div>
      <div class="calendar-days">
        <div 
          v-for="day in calendarDays" 
          :key="day.date"
          class="calendar-day"
          :class="{ 
            checked: day.checkedIn, 
            today: day.isToday,
            other: day.isOtherMonth,
            'can-check': day.isToday && !day.checkedIn && !todayStatus.checkedInToday
          }"
        >
          <span class="day-number">{{ day.day }}</span>
          <div v-if="day.rewards" class="day-rewards">
            <span v-if="day.rewards.gold" class="mini-reward">💰{{ day.rewards.gold }}</span>
            <span v-if="day.rewards.exp" class="mini-reward">✨{{ day.rewards.exp }}</span>
          </div>
          <span v-if="day.checkedIn" class="check-mark">✓</span>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { gameApi } from '../api/game'

const props = defineProps({
  playerId: {
    type: Number,
    required: true
  }
})

const emit = defineEmits(['checkedIn'])

const checkingIn = ref(false)
const todayStatus = reactive({
  checkedInToday: false,
  consecutiveDays: 0,
  todayReward: null
})
const calendarDays = ref([])
const currentYear = ref(new Date().getFullYear())
const currentMonth = ref(new Date().getMonth() + 1)

onMounted(() => {
  loadCheckInStatus()
  loadCalendar()
})

async function loadCheckInStatus() {
  try {
    const result = await gameApi.getCheckInStatus(props.playerId)
    todayStatus.checkedInToday = result.checkedInToday
    todayStatus.consecutiveDays = result.consecutiveDays
    todayStatus.todayReward = result.todayReward
  } catch (e) {
    console.error('加载签到状态失败', e)
  }
}

async function loadCalendar() {
  try {
    const result = await gameApi.getCheckInCalendar(props.playerId, currentYear.value, currentMonth.value)
    calendarDays.value = result.days
  } catch (e) {
    console.error('加载签到日历失败', e)
  }
}

function changeMonth(delta) {
  currentMonth.value += delta
  if (currentMonth.value > 12) {
    currentMonth.value = 1
    currentYear.value++
  } else if (currentMonth.value < 1) {
    currentMonth.value = 12
    currentYear.value--
  }
  loadCalendar()
}

async function handleCheckIn() {
  checkingIn.value = true
  try {
    const result = await gameApi.doCheckIn(props.playerId)
    todayStatus.checkedInToday = true
    todayStatus.consecutiveDays = result.consecutiveDays
    emit('checkedIn', result)
    loadCalendar()
  } catch (e) {
    console.error('签到失败', e)
    throw e
  } finally {
    checkingIn.value = false
  }
}
</script>

<style scoped>
.checkin-screen {
  padding: 20px;
  max-width: 600px;
  margin: 0 auto;
}

.checkin-header {
  text-align: center;
  margin-bottom: 24px;
}

.checkin-header h2 {
  font-size: 24px;
  color: #333;
  margin-bottom: 8px;
}

.checkin-subtitle {
  color: #666;
  font-size: 14px;
}

.today-reward-card {
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  border-radius: 16px;
  padding: 20px;
  display: flex;
  align-items: center;
  gap: 16px;
  margin-bottom: 24px;
  color: white;
  box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
}

.reward-icon {
  font-size: 48px;
}

.reward-content {
  flex: 1;
}

.reward-title {
  font-size: 14px;
  opacity: 0.9;
  margin-bottom: 8px;
}

.reward-items {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
}

.reward-item {
  background: rgba(255, 255, 255, 0.2);
  padding: 4px 12px;
  border-radius: 20px;
  font-size: 14px;
}

.consecutive-badge {
  margin-top: 8px;
  font-size: 12px;
  opacity: 0.9;
}

.checkin-btn {
  padding: 12px 24px;
  border-radius: 25px;
  border: none;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s;
}

.checkin-btn.primary {
  background: #ffd700;
  color: #333;
}

.checkin-btn:hover:not(:disabled) {
  transform: scale(1.05);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
}

.checkin-btn:disabled {
  opacity: 0.7;
  cursor: not-allowed;
}

.checked-in-badge {
  background: rgba(255, 255, 255, 0.2);
  padding: 8px 16px;
  border-radius: 20px;
  font-size: 14px;
}

.calendar-container {
  background: white;
  border-radius: 16px;
  padding: 20px;
  box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
}

.calendar-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 16px;
}

.calendar-nav {
  width: 32px;
  height: 32px;
  border-radius: 50%;
  border: none;
  background: #f0f0f0;
  cursor: pointer;
  font-size: 18px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.calendar-nav:hover {
  background: #e0e0e0;
}

.calendar-title {
  font-weight: 600;
  color: #333;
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
  color: #999;
  padding: 8px 0;
}

.calendar-days {
  display: grid;
  grid-template-columns: repeat(7, 1fr);
  gap: 4px;
}

.calendar-day {
  aspect-ratio: 1;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  border-radius: 8px;
  font-size: 14px;
  position: relative;
  cursor: pointer;
  transition: all 0.2s;
  padding: 4px;
}

.calendar-day:hover:not(.other) {
  background: #f5f5f5;
}

.calendar-day.other {
  color: #ccc;
}

.calendar-day.today {
  background: #e3f2fd;
  border: 2px solid #2196f3;
}

.calendar-day.today.can-check {
  animation: pulse 2s infinite;
}

.calendar-day.checked {
  background: #e8f5e9;
  color: #2e7d32;
}

@keyframes pulse {
  0%, 100% { box-shadow: 0 0 0 0 rgba(33, 150, 243, 0.4); }
  50% { box-shadow: 0 0 0 6px rgba(33, 150, 243, 0); }
}

.day-number {
  font-weight: 500;
}

.day-rewards {
  display: flex;
  gap: 2px;
  font-size: 8px;
  margin-top: 2px;
}

.mini-reward {
  opacity: 0.7;
}

.check-mark {
  position: absolute;
  top: 2px;
  right: 4px;
  font-size: 10px;
  color: #4caf50;
  font-weight: bold;
}
</style>