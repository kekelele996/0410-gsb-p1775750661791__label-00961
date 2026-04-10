// 游戏API封装
const API_BASE = '/api/game'

async function request(url, options = {}) {
  const response = await fetch(API_BASE + url, {
    headers: {
      'Content-Type': 'application/json',
      ...options.headers
    },
    ...options
  })
  
  const data = await response.json()
  
  if (!response.ok) {
    throw new Error(data.message || '请求失败')
  }
  
  return data
}

export const gameApi = {
  // 获取游戏信息
  getInfo() {
    return request('/info')
  },
  
  // 注册
  register(username, password, nickname) {
    return request('/register', {
      method: 'POST',
      body: JSON.stringify({ username, password, nickname })
    })
  },
  
  // 登录
  login(username, password) {
    return request('/login', {
      method: 'POST',
      body: JSON.stringify({ username, password })
    })
  },
  
  // 获取玩家状态
  getPlayerState(playerId) {
    return request(`/player/${playerId}/state`)
  },
  
  // 获取当前地图状态
  getMapState(playerId) {
    return request(`/player/${playerId}/map`)
  },
  
  // 移动到地图
  move(playerId, mapId) {
    return request(`/player/${playerId}/move`, {
      method: 'POST',
      body: JSON.stringify({ map_id: mapId })
    })
  },
  
  // 与NPC交谈
  talk(playerId, npcId) {
    return request(`/player/${playerId}/talk`, {
      method: 'POST',
      body: JSON.stringify({ npc_id: npcId })
    })
  },
  
  // 使用物品
  useItem(playerId, itemCode) {
    return request(`/player/${playerId}/use-item`, {
      method: 'POST',
      body: JSON.stringify({ item_code: itemCode })
    })
  },
  
  // 获取背包
  getInventory(playerId) {
    return request(`/player/${playerId}/inventory`)
  },
  
  // 获取技能列表
  getSkills(playerId) {
    return request(`/player/${playerId}/skills`)
  },
  
  // 开始战斗
  startBattle(playerId, npcId) {
    return request(`/player/${playerId}/battle/start`, {
      method: 'POST',
      body: JSON.stringify({ npc_id: npcId })
    })
  },
  
  // 战斗回合
  battleTurn(playerId, skillCode, enemyState) {
    return request(`/player/${playerId}/battle/turn`, {
      method: 'POST',
      body: JSON.stringify({ skill_code: skillCode, enemy_state: enemyState })
    })
  },
  
  // 渲染页面
  renderPage(playerId, type) {
    return request(`/player/${playerId}/page?type=${type}`)
  },
  
  // 获取商店物品
  getShopItems(playerId, npcId) {
    return request(`/player/${playerId}/shop`, {
      method: 'POST',
      body: JSON.stringify({ npc_id: npcId })
    })
  },
  
  // 购买物品
  buyItem(playerId, npcId, itemCode, quantity = 1) {
    return request(`/player/${playerId}/shop/buy`, {
      method: 'POST',
      body: JSON.stringify({ npc_id: npcId, item_code: itemCode, quantity })
    })
  },
  
  // 出售物品
  sellItem(playerId, itemCode, quantity = 1) {
    return request(`/player/${playerId}/shop/sell`, {
      method: 'POST',
      body: JSON.stringify({ item_code: itemCode, quantity })
    })
  },
  
  // 获取任务列表
  getQuests(playerId) {
    return request(`/player/${playerId}/quests`)
  },
  
  // 接受任务
  acceptQuest(playerId, questId) {
    return request(`/player/${playerId}/quests/accept`, {
      method: 'POST',
      body: JSON.stringify({ quest_id: questId })
    })
  },
  
  // 完成任务
  completeQuest(playerId, questId) {
    return request(`/player/${playerId}/quests/complete`, {
      method: 'POST',
      body: JSON.stringify({ quest_id: questId })
    })
  },

  // 获取签到状态
  getCheckInStatus(playerId) {
    return request(`/player/${playerId}/check-in/status`)
  },

  // 执行签到
  doCheckIn(playerId) {
    return request(`/player/${playerId}/check-in`, {
      method: 'POST'
    })
  },

  // 获取签到日历
  getCheckInCalendar(playerId, year, month) {
    let url = `/player/${playerId}/check-in/calendar`
    if (year && month) {
      url += `?year=${year}&month=${month}`
    }
    return request(url)
  }
}
