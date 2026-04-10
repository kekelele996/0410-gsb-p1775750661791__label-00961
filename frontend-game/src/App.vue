<template>
  <div class="game-container">
    <!-- 登录/注册界面 -->
    <div v-if="!player" class="login-screen">
      <div class="login-card">
        <div class="login-header">
          <span class="login-icon">⚔️</span>
          <h1 class="login-title">{{ gameInfo?.name || '文字冒险' }}</h1>
          <p class="login-subtitle">{{ gameInfo?.description || '开始你的冒险之旅' }}</p>
        </div>
        
        <!-- 登录表单 -->
        <form v-if="authMode === 'login'" class="login-form" @submit.prevent="handleLogin">
          <div class="input-group">
            <label>用户名</label>
            <div class="input-wrapper">
              <input v-model="loginForm.username" placeholder="输入用户名" required />
              <span class="input-icon">👤</span>
            </div>
          </div>
          <div class="input-group">
            <label>密码</label>
            <div class="input-wrapper">
              <input v-model="loginForm.password" type="password" placeholder="输入密码" required />
              <span class="input-icon">🔒</span>
            </div>
          </div>
          <button type="submit" class="login-btn" :disabled="loading">
            {{ loading ? '🔄 登录中...' : '🚀 登录' }}
          </button>
          <p class="auth-switch">
            还没有账号？<a href="#" @click.prevent="authMode = 'register'">立即注册</a>
          </p>
        </form>
        
        <!-- 注册表单 -->
        <form v-else class="login-form" @submit.prevent="handleRegister">
          <div class="input-group">
            <label>用户名</label>
            <div class="input-wrapper">
              <input v-model="registerForm.username" placeholder="3-20个字符" required />
              <span class="input-icon">👤</span>
            </div>
          </div>
          <div class="input-group">
            <label>密码</label>
            <div class="input-wrapper">
              <input v-model="registerForm.password" type="password" placeholder="至少6个字符" required />
              <span class="input-icon">🔒</span>
            </div>
          </div>
          <div class="input-group">
            <label>确认密码</label>
            <div class="input-wrapper">
              <input v-model="registerForm.confirmPassword" type="password" placeholder="再次输入密码" required />
              <span class="input-icon">🔒</span>
            </div>
          </div>
          <div class="input-group">
            <label>昵称（可选）</label>
            <div class="input-wrapper">
              <input v-model="registerForm.nickname" placeholder="游戏中显示的名字" />
              <span class="input-icon">✨</span>
            </div>
          </div>
          <button type="submit" class="login-btn" :disabled="loading">
            {{ loading ? '🔄 注册中...' : '✨ 注册' }}
          </button>
          <p class="auth-switch">
            已有账号？<a href="#" @click.prevent="authMode = 'login'">立即登录</a>
          </p>
        </form>
        
        <div class="login-footer">
          <p class="login-footer-text">踏入未知的世界，书写你的传奇</p>
        </div>
      </div>
    </div>

    <!-- 游戏主界面 -->
    <template v-else>
      <!-- 顶部状态栏 -->
      <div class="status-bar">
        <div class="player-info">
          <div class="player-avatar">⚔️</div>
          <div class="player-details">
            <span class="player-name">{{ player.nickname || player.username }}</span>
            <span class="player-level">Lv.{{ player.level }}</span>
          </div>
        </div>
        <div class="stat-bars">
          <div class="stat-bar">
            <div class="bar-container">
              <div class="bar-fill hp" :style="{ width: hpPercent + '%' }"></div>
            </div>
            <div class="stat-label">{{ attrs.hp }}/{{ attrs.max_hp }}</div>
          </div>
          <div class="stat-bar">
            <div class="bar-container">
              <div class="bar-fill mp" :style="{ width: mpPercent + '%' }"></div>
            </div>
            <div class="stat-label">{{ attrs.mp }}/{{ attrs.max_mp }}</div>
          </div>
        </div>
        <button 
          class="checkin-entry-btn"
          @click="openCheckIn"
          :class="{ 'has-reward': !checkInStatus.checkedInToday }"
          title="每日签到"
        >
          📅
          <span v-if="!checkInStatus.checkedInToday" class="checkin-dot"></span>
        </button>
        <button class="logout-btn" @click="handleLogout" title="退出登录">🚪</button>
      </div>

      <!-- 主内容区 -->
      <div class="main-content">
        <!-- 战斗界面 -->
        <BattleScreen 
          v-if="currentView === 'battle'" 
          :player="player"
          :enemy="battleState.enemy"
          :skills="skills"
          :log="battleState.log"
          @use-skill="handleUseSkill"
          @flee="handleFlee"
        />

        <!-- 地图/探索界面 -->
        <template v-else-if="currentView === 'map'">
          <!-- 任务提示卡片 -->
          <div v-if="activeQuests.length > 0" class="quest-hint-card" @click="openQuestPanel">
            <div class="quest-hint-icon">📜</div>
            <div class="quest-hint-content">
              <div class="quest-hint-title">当前任务</div>
              <div class="quest-hint-name">{{ activeQuests[0].name }}</div>
              <div class="quest-hint-progress" v-if="activeQuests[0].conditions?.kill">
                击杀进度: {{ activeQuests[0].progress?.kill?.[activeQuests[0].conditions.kill.target] || 0 }}/{{ activeQuests[0].conditions.kill.count }}
              </div>
            </div>
            <div class="quest-hint-arrow">›</div>
          </div>
          <div v-else class="quest-hint-card new" @click="openQuestPanel">
            <div class="quest-hint-icon">✨</div>
            <div class="quest-hint-content">
              <div class="quest-hint-title">新手引导</div>
              <div class="quest-hint-name">去训练场找训练师杰克接取任务</div>
            </div>
            <div class="quest-hint-arrow">›</div>
          </div>

          <div class="location-card">
            <div class="location-header">
              <span class="location-icon">📍</span>
              <h2 class="location-name">{{ mapState?.map?.name || '未知地点' }}</h2>
            </div>
            <p class="location-desc">{{ mapState?.map?.description || '一片神秘的区域...' }}</p>
          </div>

          <div class="actions">
            <button 
              v-for="action in mapState?.actions" 
              :key="action.type + action.target_id"
              class="action-btn"
              :class="[action.type, { locked: action.locked }]"
              @click="handleAction(action)"
            >
              <span class="action-icon">{{ action.locked ? '🔒' : getActionIcon(action.type) }}</span>
              <span class="action-label">{{ action.label }}</span>
              <span class="action-arrow">›</span>
            </button>
          </div>
          
          <div v-if="!mapState?.actions?.length" class="empty-actions">
            <p>这里似乎没什么可做的...</p>
          </div>
        </template>

        <!-- 背包界面 -->
        <InventoryScreen 
          v-else-if="currentView === 'inventory'"
          :items="inventory.items"
          :gold="inventory.gold"
          @use-item="handleUseItem"
        />

        <!-- 状态界面 -->
        <StatusScreen 
          v-else-if="currentView === 'status'"
          :player="player"
        />

        <!-- 签到界面 -->
        <CheckInScreen
          v-else-if="currentView === 'checkin'"
          :player-id="player.id"
          @checked-in="handleCheckInSuccess"
        />
      </div>

      <!-- 底部导航 -->
      <div class="bottom-nav">
        <button 
          class="nav-btn" 
          :class="{ active: currentView === 'map' }"
          @click="currentView = 'map'"
        >
          <span class="nav-icon">🗺️</span>
          <span class="nav-label">探索</span>
        </button>
        <button 
          class="nav-btn"
          :class="{ active: currentView === 'inventory' }"
          @click="showInventory"
        >
          <span class="nav-icon">🎒</span>
          <span class="nav-label">背包</span>
        </button>
        <button 
          class="nav-btn quest-nav"
          @click="openQuestPanel"
        >
          <span class="nav-icon">📜</span>
          <span class="nav-label">任务</span>
          <span v-if="activeQuests.length > 0" class="quest-badge">{{ activeQuests.length }}</span>
        </button>
        <button 
          class="nav-btn"
          :class="{ active: currentView === 'status' }"
          @click="currentView = 'status'"
        >
          <span class="nav-icon">👤</span>
          <span class="nav-label">状态</span>
        </button>
        <button 
          class="nav-btn"
          :class="{ active: currentView === 'checkin' }"
          @click="openCheckIn"
        >
          <span class="nav-icon">📅</span>
          <span class="nav-label">签到</span>
          <span v-if="!checkInStatus.checkedInToday" class="nav-badge"></span>
        </button>
      </div>
    </template>

    <!-- 对话框 -->
    <DialogBox 
      v-if="dialog.show"
      :title="dialog.title"
      :content="dialog.content"
      :options="dialog.options"
      @close="dialog.show = false"
      @select="handleDialogSelect"
    />

    <!-- 商店界面 -->
    <ShopScreen
      v-if="shop.show"
      :shop-name="shop.name"
      :items="shop.items"
      :inventory="inventory.items"
      :player-gold="player?.attributes?.gold || 0"
      @close="shop.show = false"
      @buy="handleBuyItem"
      @sell="handleSellItem"
    />

    <!-- 任务界面 -->
    <QuestScreen
      v-if="quest.show"
      :npc-name="quest.npcName"
      :available="quest.available"
      :active="quest.active"
      :completed="quest.completed"
      @close="quest.show = false"
      @accept="handleAcceptQuest"
      @complete="handleCompleteQuest"
    />

    <!-- 消息提示 -->
    <div v-if="toast.show" class="toast" :class="toast.type">
      {{ toast.message }}
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { gameApi } from './api/game'
import BattleScreen from './components/BattleScreen.vue'
import InventoryScreen from './components/InventoryScreen.vue'
import StatusScreen from './components/StatusScreen.vue'
import DialogBox from './components/DialogBox.vue'
import ShopScreen from './components/ShopScreen.vue'
import QuestScreen from './components/QuestScreen.vue'
import CheckInScreen from './components/CheckInScreen.vue'

// 状态
const loading = ref(false)
const gameInfo = ref(null)
const player = ref(null)
const mapState = ref(null)
const skills = ref([])
const inventory = reactive({ items: [], gold: 0 })
const currentView = ref('map')

// 签到状态
const checkInStatus = reactive({
  checkedInToday: false,
  consecutiveDays: 0
})

// 战斗状态
const battleState = reactive({
  active: false,
  enemy: null,
  log: []
})

// 认证模式
const authMode = ref('login')

// 登录表单
const loginForm = reactive({
  username: '',
  password: ''
})

// 注册表单
const registerForm = reactive({
  username: '',
  password: '',
  confirmPassword: '',
  nickname: ''
})

// 对话框
const dialog = reactive({
  show: false,
  title: '',
  content: '',
  options: [],
  npcId: null
})

// 商店状态
const shop = reactive({
  show: false,
  name: '',
  items: [],
  npcId: null
})

// 任务状态
const quest = reactive({
  show: false,
  npcName: '',
  available: [],
  active: [],
  completed: []
})

// 消息提示
const toast = reactive({
  show: false,
  message: '',
  type: 'info'
})

// 计算属性
const attrs = computed(() => player.value?.attributes || {})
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

// 当前进行中的任务
const activeQuests = ref([])

// 初始化
onMounted(async () => {
  try {
    gameInfo.value = await gameApi.getInfo()
  } catch (e) {
    console.error('获取游戏信息失败', e)
  }
  
  // 检查是否有保存的登录状态
  const savedAuth = localStorage.getItem('game_auth')
  if (savedAuth) {
    try {
      const authData = JSON.parse(savedAuth)
      // 从服务器验证登录
      const result = await gameApi.login(authData.username, authData.password)
      player.value = result.player
      
      // 加载游戏数据
      await loadMapState()
      await loadSkills()
      await loadQuests()
      await loadCheckInStatus()
    } catch (e) {
      // 登录失败，清除保存的数据
      localStorage.removeItem('game_auth')
      console.error('自动登录失败', e)
    }
  }
})

// 登录
async function handleLogin() {
  if (!loginForm.username.trim() || !loginForm.password) {
    showToast('请输入用户名和密码', 'error')
    return
  }
  
  loading.value = true
  try {
    const result = await gameApi.login(loginForm.username, loginForm.password)
    player.value = result.player
    // 保存登录凭证到 localStorage
    localStorage.setItem('game_auth', JSON.stringify({
      username: loginForm.username,
      password: loginForm.password
    }))
    showToast(result.message, 'success')
    
    // 加载地图和技能
    await loadMapState()
    await loadSkills()
    await loadQuests()
  } catch (e) {
    showToast(e.message, 'error')
  } finally {
    loading.value = false
  }
}

// 注册
async function handleRegister() {
  if (!registerForm.username.trim()) {
    showToast('请输入用户名', 'error')
    return
  }
  if (!registerForm.password) {
    showToast('请输入密码', 'error')
    return
  }
  if (registerForm.password !== registerForm.confirmPassword) {
    showToast('两次输入的密码不一致', 'error')
    return
  }
  if (registerForm.password.length < 6) {
    showToast('密码长度至少6个字符', 'error')
    return
  }
  
  loading.value = true
  try {
    const result = await gameApi.register(
      registerForm.username,
      registerForm.password,
      registerForm.nickname
    )
    player.value = result.player
    // 保存登录凭证
    localStorage.setItem('game_auth', JSON.stringify({
      username: registerForm.username,
      password: registerForm.password
    }))
    showToast(result.message, 'success')
    
    // 加载游戏数据
    await loadMapState()
    await loadSkills()
    await loadQuests()
  } catch (e) {
    showToast(e.message, 'error')
  } finally {
    loading.value = false
  }
}

// 退出登录
function handleLogout() {
  player.value = null
  localStorage.removeItem('game_auth')
  currentView.value = 'map'
  authMode.value = 'login'
  // 清空表单
  loginForm.username = ''
  loginForm.password = ''
  registerForm.username = ''
  registerForm.password = ''
  registerForm.confirmPassword = ''
  registerForm.nickname = ''
  showToast('已退出登录', 'info')
}

// 加载任务列表
async function loadQuests() {
  try {
    const result = await gameApi.getQuests(player.value.id)
    activeQuests.value = result.active || []
    quest.available = result.available || []
    quest.active = result.active || []
    quest.completed = result.completed || []
  } catch (e) {
    console.error('加载任务失败', e)
  }
}

// 加载地图状态
async function loadMapState() {
  try {
    mapState.value = await gameApi.getMapState(player.value.id)
    player.value = mapState.value.player
  } catch (e) {
    showToast('加载地图失败', 'error')
  }
}

// 加载技能
async function loadSkills() {
  try {
    const result = await gameApi.getSkills(player.value.id)
    skills.value = result.skills
  } catch (e) {
    console.error('加载技能失败', e)
  }
}

// 显示背包
async function showInventory() {
  currentView.value = 'inventory'
  try {
    const result = await gameApi.getInventory(player.value.id)
    inventory.items = result.items
    inventory.gold = result.gold
  } catch (e) {
    showToast('加载背包失败', 'error')
  }
}

// 处理操作
async function handleAction(action) {
  // 检查是否被锁定（等级不足）
  if (action.locked) {
    showToast(`等级不足，需要 Lv.${action.level_required} 才能进入`, 'error')
    return
  }
  
  switch (action.type) {
    case 'move':
      await handleMove(action.target_id)
      break
    case 'talk':
      await handleTalk(action.target_id)
      break
    case 'battle':
      await handleStartBattle(action.target_id)
      break
  }
}

// 移动
async function handleMove(mapId) {
  try {
    const result = await gameApi.move(player.value.id, mapId)
    showToast(result.message, 'success')
    await loadMapState()
  } catch (e) {
    showToast(e.message, 'error')
  }
}

// 交谈
async function handleTalk(npcId) {
  try {
    const result = await gameApi.talk(player.value.id, npcId)
    dialog.title = result.npc
    dialog.content = result.message
    dialog.options = result.options || []
    dialog.npcId = npcId
    dialog.show = true
  } catch (e) {
    showToast(e.message, 'error')
  }
}

// 开始战斗
async function handleStartBattle(npcId) {
  try {
    const result = await gameApi.startBattle(player.value.id, npcId)
    battleState.active = true
    battleState.enemy = result.enemy
    battleState.log = result.log
    currentView.value = 'battle'
  } catch (e) {
    showToast(e.message, 'error')
  }
}

// 使用技能
async function handleUseSkill(skillCode) {
  try {
    const result = await gameApi.battleTurn(
      player.value.id, 
      skillCode, 
      battleState.enemy
    )
    
    battleState.log.push(...result.log)
    player.value = result.player
    
    if (result.battle_ended) {
      if (result.victory) {
        // 构建胜利消息
        let victoryMsg = `胜利！获得 ${result.exp_gained} 经验`
        if (result.drops?.gold > 0) {
          victoryMsg += ` + ${result.drops.gold} 金币`
        }
        showToast(victoryMsg, 'success')
        
        // 显示掉落物品
        if (result.drops?.items?.length > 0) {
          const dropNames = result.drops.items.map(d => `${d.name}x${d.quantity}`).join(', ')
          setTimeout(() => showToast(`获得: ${dropNames}`, 'success'), 1500)
        }
        
        if (result.leveled_up) {
          setTimeout(() => showToast(`升级到 ${result.new_level} 级！`, 'success'), 3000)
        }
      } else {
        showToast('战斗失败...', 'error')
      }
      
      battleState.active = false
      currentView.value = 'map'
      await loadMapState()
      await loadQuests() // 刷新任务进度
    } else {
      // 更新敌人HP
      battleState.enemy.attributes.hp = result.enemy_hp
    }
  } catch (e) {
    showToast(e.message, 'error')
  }
}

// 逃跑
function handleFlee() {
  battleState.active = false
  currentView.value = 'map'
  showToast('你逃离了战斗', 'info')
}

// 使用物品
async function handleUseItem(itemCode) {
  try {
    const result = await gameApi.useItem(player.value.id, itemCode)
    showToast(result.message, 'success')
    player.value = result.player
    await showInventory()
  } catch (e) {
    showToast(e.message, 'error')
  }
}

// 对话框选择
async function handleDialogSelect(option) {
  dialog.show = false
  
  if (option.type === 'shop') {
    // 打开商店
    await openShop(dialog.npcId)
  } else if (option.type === 'quest') {
    // 打开任务
    await openQuest(dialog.title)
  } else if (option.type === 'battle') {
    // 开始战斗（与NPC切磋）
    await handleStartBattle(dialog.npcId)
  }
}

// 打开商店
async function openShop(npcId) {
  try {
    // 先加载背包数据
    const invResult = await gameApi.getInventory(player.value.id)
    inventory.items = invResult.items
    inventory.gold = invResult.gold
    
    // 再加载商店数据
    const result = await gameApi.getShopItems(player.value.id, npcId)
    shop.name = result.shop_name
    shop.items = result.items
    shop.npcId = npcId
    shop.show = true
  } catch (e) {
    showToast(e.message, 'error')
  }
}

// 购买物品
async function handleBuyItem(itemCode, quantity) {
  try {
    const result = await gameApi.buyItem(player.value.id, shop.npcId, itemCode, quantity)
    showToast(result.message, 'success')
    // 更新玩家金币
    player.value.attributes.gold = result.player_gold
    // 刷新背包数据
    const invResult = await gameApi.getInventory(player.value.id)
    inventory.items = invResult.items
    inventory.gold = invResult.gold
  } catch (e) {
    showToast(e.message, 'error')
  }
}

// 出售物品
async function handleSellItem(itemCode, quantity) {
  try {
    const result = await gameApi.sellItem(player.value.id, itemCode, quantity)
    showToast(result.message, 'success')
    // 更新玩家金币
    player.value.attributes.gold = result.player_gold
    // 刷新背包
    await showInventory()
  } catch (e) {
    showToast(e.message, 'error')
  }
}

// 打开任务
async function openQuest(npcName) {
  try {
    const result = await gameApi.getQuests(player.value.id)
    quest.npcName = npcName
    quest.available = result.available
    quest.active = result.active
    quest.completed = result.completed
    activeQuests.value = result.active || []
    quest.show = true
  } catch (e) {
    showToast(e.message, 'error')
  }
}

// 打开任务面板（从底部导航）
async function openQuestPanel() {
  try {
    const result = await gameApi.getQuests(player.value.id)
    quest.npcName = '任务列表'
    quest.available = result.available
    quest.active = result.active
    quest.completed = result.completed
    activeQuests.value = result.active || []
    quest.show = true
  } catch (e) {
    showToast(e.message, 'error')
  }
}

// 接受任务
async function handleAcceptQuest(questId) {
  try {
    const result = await gameApi.acceptQuest(player.value.id, questId)
    showToast(result.message, 'success')
    // 刷新任务列表
    await loadQuests()
  } catch (e) {
    showToast(e.message, 'error')
  }
}

// 完成任务
async function handleCompleteQuest(questId) {
  try {
    const result = await gameApi.completeQuest(player.value.id, questId)
    showToast(result.message, 'success')
    
    // 显示奖励
    if (result.rewards?.length > 0) {
      setTimeout(() => {
        showToast(`奖励: ${result.rewards.join(', ')}`, 'success')
      }, 1000)
    }
    
    if (result.leveled_up) {
      setTimeout(() => {
        showToast(`升级到 ${result.new_level} 级！`, 'success')
      }, 2000)
    }
    
    // 更新玩家状态
    player.value = result.player
    
    // 刷新任务列表
    await loadQuests()
  } catch (e) {
    showToast(e.message, 'error')
  }
}

// 获取操作图标
function getActionIcon(type) {
  const icons = {
    move: '🚶',
    talk: '💬',
    battle: '⚔️',
    item: '📦'
  }
  return icons[type] || '❓'
}

// 加载签到状态
async function loadCheckInStatus() {
  try {
    const result = await gameApi.getCheckInStatus(player.value.id)
    checkInStatus.checkedInToday = result.checkedInToday
    checkInStatus.consecutiveDays = result.consecutiveDays
  } catch (e) {
    console.error('加载签到状态失败', e)
  }
}

// 打开签到界面
function openCheckIn() {
  currentView.value = 'checkin'
}

// 签到成功处理
function handleCheckInSuccess(result) {
  checkInStatus.checkedInToday = true
  checkInStatus.consecutiveDays = result.consecutiveDays
  // 更新玩家属性
  if (result.player) {
    player.value = result.player
  }
  // 显示奖励
  let rewardMsg = '签到成功！'
  if (result.rewards) {
    const rewards = []
    if (result.rewards.gold) rewards.push(`${result.rewards.gold}金币`)
    if (result.rewards.exp) rewards.push(`${result.rewards.exp}经验`)
    if (result.rewards.items?.length) rewards.push(...result.rewards.items.map(i => i.name))
    rewardMsg += ` 获得: ${rewards.join('、')}`
  }
  showToast(rewardMsg, 'success')
}

// 显示提示
function showToast(message, type = 'info') {
  toast.message = message
  toast.type = type
  toast.show = true
  setTimeout(() => {
    toast.show = false
  }, 3000)
}
</script>
