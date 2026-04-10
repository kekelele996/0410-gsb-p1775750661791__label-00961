<template>
  <div class="page-container">
    <!-- 统计卡片 -->
    <div class="stats-grid">
      <div class="stat-card" v-for="(item, key) in statItems" :key="key">
        <div class="stat-icon" :class="item.color">
          <el-icon><component :is="item.icon" /></el-icon>
        </div>
        <div class="stat-value">{{ stats[key] || 0 }}</div>
        <div class="stat-label">{{ item.label }}</div>
      </div>
    </div>

    <!-- 操作日志 -->
    <div class="card">
      <div class="card-header">
        <div>
          <div class="title">
            <span class="icon primary"><el-icon><List /></el-icon></span>
            操作日志
          </div>
          <div class="subtitle">记录所有管理员的操作行为</div>
        </div>
        <div class="actions">
          <el-button @click="fetchOperations"><el-icon><Refresh /></el-icon></el-button>
        </div>
      </div>

      <div class="search-bar">
        <el-select v-model="filterModule" placeholder="筛选模块" clearable style="width: 150px">
          <el-option v-for="mod in modules" :key="mod" :label="moduleLabels[mod] || mod" :value="mod" />
        </el-select>
        <el-select v-model="filterAction" placeholder="筛选操作" clearable style="width: 120px">
          <el-option v-for="act in actions" :key="act" :label="act" :value="act" />
        </el-select>
        <el-date-picker v-model="dateRange" type="daterange" range-separator="至" start-placeholder="开始" end-placeholder="结束" value-format="YYYY-MM-DD" style="width: 260px" />
        <el-button type="primary" @click="handleSearch">搜索</el-button>
        <el-button @click="handleReset">重置</el-button>
      </div>

      <el-table :data="operations" v-loading="loadingOps" stripe>
        <el-table-column prop="id" label="ID" width="70" align="center" />
        <el-table-column prop="admin_name" label="操作人" width="100">
          <template #default="{ row }">
            <div class="user-cell">
              <div class="avatar-mini">{{ (row.admin_name || 'A').charAt(0) }}</div>
              <span>{{ row.admin_name || '—' }}</span>
            </div>
          </template>
        </el-table-column>
        <el-table-column prop="module" label="模块" width="100">
          <template #default="{ row }">
            <el-tag size="small">{{ moduleLabels[row.module] || row.module }}</el-tag>
          </template>
        </el-table-column>
        <el-table-column prop="action" label="操作" width="90">
          <template #default="{ row }">
            <el-tag :type="getActionType(row.action)" size="small">{{ row.action }}</el-tag>
          </template>
        </el-table-column>
        <el-table-column prop="target_id" label="目标" width="80" align="center">
          <template #default="{ row }">
            <code v-if="row.target_id">{{ row.target_id }}</code>
            <span v-else class="text-secondary">—</span>
          </template>
        </el-table-column>
        <el-table-column prop="content" label="内容" min-width="200">
          <template #default="{ row }">
            <span class="content-preview" @click="showContent(row.content)">
              {{ truncateContent(row.content) }}
            </span>
          </template>
        </el-table-column>
        <el-table-column prop="ip" label="IP" width="120" />
        <el-table-column prop="created_at" label="时间" width="160" />
      </el-table>

      <el-pagination v-model:current-page="opsPage" v-model:page-size="opsPageSize" :total="opsTotal" :page-sizes="[10, 20, 50]" layout="total, sizes, prev, pager, next" style="margin-top: 20px; justify-content: flex-end" @change="fetchOperations" />
    </div>

    <!-- 日志文件 -->
    <div class="card">
      <div class="card-header">
        <div>
          <div class="title">
            <span class="icon warning"><el-icon><Document /></el-icon></span>
            日志文件
          </div>
          <div class="subtitle">系统运行日志文件管理</div>
        </div>
        <div class="actions">
          <el-button @click="fetchLogFiles"><el-icon><Refresh /></el-icon></el-button>
          <el-popconfirm title="确定清理30天前的日志？" @confirm="cleanupLogs">
            <template #reference>
              <el-button type="warning">清理过期日志</el-button>
            </template>
          </el-popconfirm>
        </div>
      </div>

      <el-table :data="logFiles" v-loading="loadingFiles" stripe>
        <el-table-column prop="name" label="文件名" min-width="220">
          <template #default="{ row }">
            <div class="file-cell">
              <el-icon class="file-icon"><Document /></el-icon>
              <span>{{ row.name }}</span>
            </div>
          </template>
        </el-table-column>
        <el-table-column prop="type" label="类型" width="120">
          <template #default="{ row }">
            <el-tag :type="getLogTypeTag(row.type)" size="small">{{ logTypeLabels[row.type] || row.type }}</el-tag>
          </template>
        </el-table-column>
        <el-table-column prop="size_formatted" label="大小" width="100" />
        <el-table-column prop="modified" label="修改时间" width="170" />
        <el-table-column label="操作" width="100" align="center">
          <template #default="{ row }">
            <el-button type="primary" link @click="viewLog(row.name)">
              <el-icon><View /></el-icon> 查看
            </el-button>
          </template>
        </el-table-column>
      </el-table>
    </div>

    <!-- 日志内容弹窗 -->
    <el-dialog v-model="logDialogVisible" :title="currentLogFile" width="900px" top="5vh">
      <div class="log-content" v-loading="loadingContent">
        <pre v-for="(line, index) in logContent" :key="index" :class="getLogClass(line)">{{ line }}</pre>
        <div v-if="!logContent.length && !loadingContent" class="empty-log">暂无日志内容</div>
      </div>
    </el-dialog>

    <!-- 操作内容弹窗 -->
    <el-dialog v-model="contentDialogVisible" title="操作内容详情" width="700px">
      <div class="content-detail">
        <pre>{{ currentContent }}</pre>
      </div>
      <template #footer>
        <el-button @click="contentDialogVisible = false">关闭</el-button>
        <el-button type="primary" @click="copyContent">复制</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import { logApi } from '@/api'
import { ElMessage } from 'element-plus'
import { User, Box, MapLocation, MagicStick, List, Refresh, Document, View } from '@element-plus/icons-vue'

const stats = ref({})
const statItems = {
  players: { label: '玩家数', icon: User, color: 'primary' },
  items: { label: '物品数', icon: Box, color: 'success' },
  npcs: { label: 'NPC数', icon: User, color: 'warning' },
  maps: { label: '地图数', icon: MapLocation, color: 'danger' },
  skills: { label: '技能数', icon: MagicStick, color: 'primary' },
  operations_today: { label: '今日操作', icon: List, color: 'success' }
}

const moduleLabels = {
  auth: '认证', game_info: '游戏信息', player: '玩家', attribute: '属性',
  skill: '技能', quest: '任务', map: '地图', item: '物品', npc: 'NPC',
  log: '日志', event: '事件', page_template: '页面模板'
}

const logTypeLabels = {
  application: '应用', error: '错误', access: '访问', query: '查询', metrics: '性能', other: '其他'
}

const operations = ref([])
const loadingOps = ref(false)
const filterModule = ref('')
const filterAction = ref('')
const dateRange = ref(null)
const opsPage = ref(1)
const opsPageSize = ref(10)
const opsTotal = ref(0)
const modules = ref([])
const actions = ref([])

const logFiles = ref([])
const loadingFiles = ref(false)
const logDialogVisible = ref(false)
const currentLogFile = ref('')
const logContent = ref([])
const logLines = ref(100)
const logFilter = ref('')
const loadingContent = ref(false)

const contentDialogVisible = ref(false)
const currentContent = ref('')

const fetchStats = async () => {
  try {
    const res = await logApi.stats()
    stats.value = res.data
  } catch (e) { console.error(e) }
}

const fetchModules = async () => {
  try {
    const res = await logApi.modules()
    modules.value = res.data
  } catch (e) { console.error(e) }
}

const fetchActions = async () => {
  try {
    const res = await logApi.actions({ module: filterModule.value || undefined })
    actions.value = res.data
  } catch (e) { console.error(e) }
}

const fetchOperations = async () => {
  loadingOps.value = true
  try {
    const params = { page: opsPage.value, page_size: opsPageSize.value }
    if (filterModule.value) params.module = filterModule.value
    if (filterAction.value) params.action = filterAction.value
    if (dateRange.value?.length === 2) {
      params.start_date = dateRange.value[0]
      params.end_date = dateRange.value[1]
    }
    const res = await logApi.operations(params)
    operations.value = res.data
    opsTotal.value = res.total
  } finally { loadingOps.value = false }
}

const handleSearch = async () => {
  opsPage.value = 1
  await fetchOperations()
  ElMessage.success('搜索完成')
}

const handleReset = async () => {
  filterModule.value = ''
  filterAction.value = ''
  dateRange.value = null
  opsPage.value = 1
  await fetchOperations()
  ElMessage.success('已重置')
}

const fetchLogFiles = async () => {
  loadingFiles.value = true
  try {
    const res = await logApi.files()
    logFiles.value = res.data
  } finally { loadingFiles.value = false }
}

const viewLog = (filename) => {
  currentLogFile.value = filename
  logDialogVisible.value = true
  loadLogContent()
}

const loadLogContent = async () => {
  loadingContent.value = true
  try {
    const params = { file: currentLogFile.value, lines: logLines.value }
    if (logFilter.value) params.filter = logFilter.value
    const res = await logApi.read(params)
    logContent.value = res.data.lines
  } finally { loadingContent.value = false }
}

const downloadLog = () => {
  const content = logContent.value.join('\n')
  const blob = new Blob([content], { type: 'text/plain' })
  const url = URL.createObjectURL(blob)
  const a = document.createElement('a')
  a.href = url
  a.download = currentLogFile.value
  a.click()
  URL.revokeObjectURL(url)
}

const cleanupLogs = async () => {
  try {
    const res = await logApi.cleanup({ keep_days: 30 })
    ElMessage.success(`清理完成，删除了 ${res.data.deleted} 个文件`)
    fetchLogFiles()
  } catch (e) { ElMessage.error('清理失败') }
}

const getActionType = (action) => {
  if (action === 'create') return 'success'
  if (action === 'update') return 'warning'
  if (action === 'delete') return 'danger'
  return 'info'
}

const getLogTypeTag = (type) => {
  if (type === 'error') return 'danger'
  if (type === 'access') return 'success'
  if (type === 'metrics') return 'warning'
  return 'info'
}

const getLogClass = (line) => {
  if (line.includes('[ERROR]') || line.includes('[CRITICAL]')) return 'log-error'
  if (line.includes('[WARNING]')) return 'log-warning'
  if (line.includes('[INFO]')) return 'log-info'
  return 'log-debug'
}

const truncateContent = (content) => {
  if (!content) return '—'
  const str = typeof content === 'string' ? content : JSON.stringify(content)
  return str.length > 50 ? str.substring(0, 50) + '...' : str
}

const showContent = (content) => {
  if (!content) return
  try {
    currentContent.value = typeof content === 'string' ? JSON.stringify(JSON.parse(content), null, 2) : JSON.stringify(content, null, 2)
  } catch {
    currentContent.value = content
  }
  contentDialogVisible.value = true
}

const copyContent = () => {
  navigator.clipboard.writeText(currentContent.value)
  ElMessage.success('已复制')
}

watch(filterModule, () => { filterAction.value = ''; fetchActions() })

onMounted(() => {
  fetchStats()
  fetchModules()
  fetchActions()
  fetchOperations()
  fetchLogFiles()
})
</script>

<style lang="scss" scoped>
.subtitle { font-size: 13px; color: var(--text-secondary); margin-top: 4px; }

.user-cell {
  display: flex;
  align-items: center;
  gap: 8px;

  .avatar-mini {
    width: 24px;
    height: 24px;
    border-radius: 6px;
    background: var(--primary-bg);
    color: var(--primary-color);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 11px;
    font-weight: 600;
  }
}

.file-cell {
  display: flex;
  align-items: center;
  gap: 8px;

  .file-icon {
    color: var(--text-secondary);
  }
}

.log-toolbar {
  display: flex;
  align-items: center;
  margin-bottom: 16px;
  padding: 12px 16px;
  background: var(--bg-secondary);
  border-radius: var(--radius-md);
}

.log-content {
  background: #1e293b;
  border-radius: var(--radius-lg);
  padding: 20px;
  max-height: 500px;
  overflow: auto;
  font-family: 'JetBrains Mono', 'Monaco', monospace;
  font-size: 12px;
  line-height: 1.8;

  pre {
    margin: 0;
    padding: 2px 0;
    white-space: pre-wrap;
    word-break: break-all;
  }

  .log-error { color: #f87171; }
  .log-warning { color: #fbbf24; }
  .log-info { color: #34d399; }
  .log-debug { color: #94a3b8; }

  .empty-log {
    text-align: center;
    color: #64748b;
    padding: 40px;
  }
}

.content-preview {
  cursor: pointer;
  color: var(--primary-color);
  
  &:hover {
    text-decoration: underline;
  }
}

.content-detail {
  background: var(--bg-secondary);
  border-radius: var(--radius-md);
  padding: 16px;
  max-height: 400px;
  overflow: auto;

  pre {
    margin: 0;
    font-family: 'JetBrains Mono', monospace;
    font-size: 13px;
    line-height: 1.6;
    white-space: pre-wrap;
    word-break: break-all;
    color: var(--text-primary);
  }
}
</style>
