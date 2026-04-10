import request from './request'

// 认证
export const authApi = {
  login: data => request.post('/auth/login', data),
  logout: () => request.post('/auth/logout'),
  info: () => request.get('/auth/info')
}

// 游戏信息
export const gameInfoApi = {
  get: () => request.get('/game-info'),
  update: data => request.put('/game-info', data)
}

// 玩家
export const playerApi = {
  list: params => request.get('/players', { params }),
  get: id => request.get(`/players/${id}`),
  update: (id, data) => request.put(`/players/${id}`, data),
  gift: (id, data) => request.post(`/players/${id}/gift`, data),
  delete: id => request.delete(`/players/${id}`)
}

// 属性
export const attributeApi = {
  list: () => request.get('/attributes'),
  create: data => request.post('/attributes', data),
  update: (id, data) => request.put(`/attributes/${id}`, data),
  delete: id => request.delete(`/attributes/${id}`)
}

// 装备类别
export const equipmentCategoryApi = {
  list: params => request.get('/equipment-categories', { params }),
  create: data => request.post('/equipment-categories', data),
  update: (id, data) => request.put(`/equipment-categories/${id}`, data),
  delete: id => request.delete(`/equipment-categories/${id}`)
}

// 技能
export const skillApi = {
  getDefaults: () => request.get('/skill-defaults'),
  updateDefaults: data => request.put('/skill-defaults', data),
  list: () => request.get('/skills'),
  create: data => request.post('/skills', data),
  update: (id, data) => request.put(`/skills/${id}`, data),
  delete: id => request.delete(`/skills/${id}`)
}

// 任务
export const questApi = {
  list: params => request.get('/quests', { params }),
  get: id => request.get(`/quests/${id}`),
  create: data => request.post('/quests', data),
  update: (id, data) => request.put(`/quests/${id}`, data),
  delete: id => request.delete(`/quests/${id}`)
}

// 地图
export const mapApi = {
  list: params => request.get('/maps', { params }),
  tree: () => request.get('/maps/tree'),
  create: data => request.post('/maps', data),
  update: (id, data) => request.put(`/maps/${id}`, data),
  delete: id => request.delete(`/maps/${id}`)
}

// 页面模板
export const pageTemplateApi = {
  list: () => request.get('/page-templates'),
  create: data => request.post('/page-templates', data),
  update: (id, data) => request.put(`/page-templates/${id}`, data),
  delete: id => request.delete(`/page-templates/${id}`)
}

// 物品分类
export const itemCategoryApi = {
  list: params => request.get('/item-categories', { params }),
  create: data => request.post('/item-categories', data),
  update: (id, data) => request.put(`/item-categories/${id}`, data),
  delete: id => request.delete(`/item-categories/${id}`)
}

// 物品
export const itemApi = {
  list: params => request.get('/items', { params }),
  create: data => request.post('/items', data),
  update: (id, data) => request.put(`/items/${id}`, data),
  delete: id => request.delete(`/items/${id}`)
}

// NPC
export const npcApi = {
  list: params => request.get('/npcs', { params }),
  create: data => request.post('/npcs', data),
  update: (id, data) => request.put(`/npcs/${id}`, data),
  delete: id => request.delete(`/npcs/${id}`)
}

// 公共事件
export const eventApi = {
  list: () => request.get('/events'),
  create: data => request.post('/events', data),
  update: (id, data) => request.put(`/events/${id}`, data),
  delete: id => request.delete(`/events/${id}`)
}

// 日志监控
export const logApi = {
  files: () => request.get('/logs/files'),
  read: params => request.get('/logs/read', { params }),
  operations: params => request.get('/logs/operations', { params }),
  stats: () => request.get('/logs/stats'),
  logStats: params => request.get('/logs/log-stats', { params }),
  modules: () => request.get('/logs/modules'),
  actions: params => request.get('/logs/actions', { params }),
  cleanup: params => request.post('/logs/cleanup', null, { params })
}

// 健康检查
export const healthApi = {
  check: () => request.get('/health')
}


// 默认导出
export default {
  auth: authApi,
  gameInfo: gameInfoApi,
  players: playerApi,
  attributes: attributeApi,
  equipmentCategories: equipmentCategoryApi,
  skills: skillApi,
  quests: questApi,
  maps: mapApi,
  pageTemplates: pageTemplateApi,
  itemCategories: itemCategoryApi,
  items: itemApi,
  npcs: npcApi,
  events: eventApi,
  logs: logApi,
  health: healthApi
}
