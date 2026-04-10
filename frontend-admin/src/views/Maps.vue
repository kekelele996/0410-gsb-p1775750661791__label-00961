<template>
  <div class="maps-layout">
    <!-- 左侧地图树 -->
    <div class="card tree-panel">
      <div class="card-header">
        <div>
          <div class="title">
            <span class="icon primary"><el-icon><MapLocation /></el-icon></span>
            地图结构
          </div>
        </div>
        <div class="actions">
          <el-button type="primary" size="small" @click="handleAddRoot">
            <el-icon><Plus /></el-icon> 新增
          </el-button>
        </div>
      </div>

      <div class="tree-container" v-loading="loading">
        <el-tree
          ref="treeRef"
          :data="treeData"
          :props="{ label: 'name', children: 'children' }"
          node-key="id"
          highlight-current
          default-expand-all
          @node-click="handleNodeClick"
        >
          <template #default="{ node, data }">
            <div class="tree-node">
              <div class="node-content">
                <el-icon class="node-icon"><MapLocation /></el-icon>
                <span class="node-name">{{ data.name }}</span>
                <el-tag v-if="data.level_required > 1" size="small" type="warning">Lv.{{ data.level_required }}</el-tag>
              </div>
              <div class="node-actions">
                <el-button type="primary" link size="small" @click.stop="handleAddChild(data)" title="添加子地图">
                  <el-icon><Plus /></el-icon>
                </el-button>
                <el-button type="danger" link size="small" @click.stop="handleDelete(data)" title="删除">
                  <el-icon><Delete /></el-icon>
                </el-button>
              </div>
            </div>
          </template>
        </el-tree>

        <div v-if="!treeData.length && !loading" class="empty-state">
          <div class="empty-icon"><el-icon><MapLocation /></el-icon></div>
          <div class="empty-title">暂无地图</div>
          <div class="empty-desc">点击上方按钮创建第一个地图</div>
        </div>
      </div>
    </div>

    <!-- 右侧编辑区 -->
    <div class="card edit-panel">
      <div class="card-header">
        <div>
          <div class="title">
            <span class="icon" :class="currentMap.id ? 'warning' : 'success'">
              <el-icon><component :is="currentMap.id ? Edit : Plus" /></el-icon>
            </span>
            {{ currentMap.id ? '编辑地图' : '新增地图' }}
          </div>
          <div class="subtitle" v-if="currentMap.id">ID: {{ currentMap.id }}</div>
        </div>
        <div class="actions" v-if="currentMap.id">
          <el-button @click="resetForm">
            <el-icon><RefreshLeft /></el-icon> 新建
          </el-button>
        </div>
      </div>

      <el-form ref="formRef" :model="currentMap" :rules="rules" label-position="top">
        <el-row :gutter="20">
          <el-col :span="12">
            <el-form-item label="地图名称" prop="name">
              <el-input v-model="currentMap.name" placeholder="如: 新手村, 村东" />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="父地图">
              <el-tree-select
                v-model="currentMap.parent_id"
                :data="treeData"
                :props="{ label: 'name', children: 'children', value: 'id' }"
                placeholder="选择父地图(留空为顶级)"
                clearable
                check-strictly
                style="width: 100%"
              />
            </el-form-item>
          </el-col>
        </el-row>

        <el-row :gutter="20">
          <el-col :span="12">
            <el-form-item label="等级要求">
              <el-input-number v-model="currentMap.level_required" :min="1" style="width: 100%" />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="排序">
              <el-input-number v-model="currentMap.sort_order" :min="0" style="width: 100%" />
            </el-form-item>
          </el-col>
        </el-row>

        <el-form-item label="地图描述">
          <el-input v-model="currentMap.description" type="textarea" :rows="3" placeholder="描述地图的环境、氛围等" />
        </el-form-item>

        <!-- 公共事件选择器 -->
        <div class="section-divider">
          <span class="divider-text">地图事件</span>
        </div>

        <el-form-item label="触发事件">
          <div class="event-selector">
            <el-select
              v-model="selectedEventIds"
              multiple
              placeholder="选择要关联的公共事件"
              style="width: 100%"
              @change="updateEventsFromSelection"
            >
              <el-option
                v-for="event in publicEvents"
                :key="event.id"
                :label="event.name"
                :value="event.id"
              >
                <div class="event-option">
                  <span class="event-name">{{ event.name }}</span>
                  <el-tag size="small" type="info">{{ event.trigger_type }}</el-tag>
                </div>
              </el-option>
            </el-select>
            <div class="event-hint">选择玩家进入此地图时可能触发的事件</div>
          </div>
        </el-form-item>

        <el-form-item label="事件触发条件">
          <div class="event-config-list" v-if="currentMap.events?.length">
            <div v-for="(evt, i) in currentMap.events" :key="i" class="event-config-item">
              <div class="event-info">
                <el-icon><Lightning /></el-icon>
                <span>{{ getEventName(evt.event_id) || `事件#${evt.event_id}` }}</span>
              </div>
              <el-select v-model="evt.trigger" size="small" placeholder="触发时机" style="width: 140px">
                <el-option value="enter" label="进入地图时" />
                <el-option value="exit" label="离开地图时" />
                <el-option value="stay" label="停留时" />
                <el-option value="random" label="随机触发" />
              </el-select>
              <el-input-number v-model="evt.chance" :min="0" :max="100" size="small" style="width: 100px" placeholder="概率%">
                <template #suffix>%</template>
              </el-input-number>
              <el-button type="danger" link size="small" @click="removeEvent(i)">
                <el-icon><Delete /></el-icon>
              </el-button>
            </div>
          </div>
          <div v-else class="empty-events">
            <el-icon><InfoFilled /></el-icon>
            <span>请先选择要关联的公共事件</span>
          </div>
        </el-form-item>

        <!-- 连接地图 -->
        <div class="section-divider">
          <span class="divider-text">地图连接</span>
        </div>

        <el-form-item label="可到达的地图">
          <el-select
            v-model="currentMap.connections"
            multiple
            placeholder="选择可以从此地图直接到达的其他地图"
            style="width: 100%"
          >
            <el-option
              v-for="map in flatMaps.filter(m => m.id !== currentMap.id)"
              :key="map.id"
              :label="map.name"
              :value="map.id"
            />
          </el-select>
          <div class="event-hint">除了父子地图关系外，还可以连接到其他地图</div>
        </el-form-item>

        <div class="form-actions">
          <el-button type="primary" size="large" @click="submitForm" :loading="saving">
            <el-icon><Check /></el-icon> 保存地图
          </el-button>
          <el-button size="large" @click="resetForm">重置</el-button>
        </div>
      </el-form>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted, watch } from 'vue'
import { mapApi, eventApi } from '@/api'
import { ElMessage, ElMessageBox } from 'element-plus'
import { MapLocation, Plus, Delete, Edit, RefreshLeft, Check, Lightning, InfoFilled } from '@element-plus/icons-vue'

const loading = ref(false)
const saving = ref(false)
const treeRef = ref()
const treeData = ref([])
const flatMaps = ref([])
const publicEvents = ref([])
const formRef = ref()

const defaultMap = { 
  id: 0, parent_id: null, name: '', description: '', 
  level_required: 1, events: [], connections: [], sort_order: 0 
}
const currentMap = reactive({ ...defaultMap })
const rules = { name: [{ required: true, message: '请输入地图名称', trigger: 'blur' }] }

// 选中的事件ID列表
const selectedEventIds = ref([])

// 从选择更新事件配置
const updateEventsFromSelection = (ids) => {
  const existingEvents = currentMap.events || []
  const existingIds = existingEvents.map(e => e.event_id)
  
  // 添加新选中的事件
  for (const id of ids) {
    if (!existingIds.includes(id)) {
      existingEvents.push({ event_id: id, trigger: 'enter', chance: 100 })
    }
  }
  
  // 移除取消选中的事件
  currentMap.events = existingEvents.filter(e => ids.includes(e.event_id))
}

// 获取事件名称
const getEventName = (eventId) => {
  const event = publicEvents.value.find(e => e.id === eventId)
  return event?.name
}

// 移除事件
const removeEvent = (index) => {
  currentMap.events.splice(index, 1)
  selectedEventIds.value = currentMap.events.map(e => e.event_id)
}

// 监听currentMap.events变化，同步selectedEventIds
watch(() => currentMap.events, (events) => {
  selectedEventIds.value = (events || []).map(e => e.event_id)
}, { deep: true })

const fetchData = async () => {
  loading.value = true
  try {
    const [treeRes, listRes, eventsRes] = await Promise.all([
      mapApi.tree(),
      mapApi.list(),
      eventApi.list()
    ])
    treeData.value = treeRes.data
    flatMaps.value = listRes.data
    publicEvents.value = eventsRes.data || []
  } finally { loading.value = false }
}

const handleNodeClick = (data) => {
  Object.assign(currentMap, { 
    ...data, 
    events: data.events || [], 
    connections: data.connections || [] 
  })
  selectedEventIds.value = (data.events || []).map(e => e.event_id)
}

const handleAddRoot = () => {
  Object.assign(currentMap, { ...defaultMap, events: [], connections: [] })
  selectedEventIds.value = []
}

const handleAddChild = (parent) => {
  Object.assign(currentMap, { ...defaultMap, parent_id: parent.id, events: [], connections: [] })
  selectedEventIds.value = []
}

const resetForm = () => {
  Object.assign(currentMap, { ...defaultMap, events: [], connections: [] })
  selectedEventIds.value = []
}

const submitForm = async () => {
  await formRef.value.validate()
  saving.value = true
  try {
    if (currentMap.id) {
      await mapApi.update(currentMap.id, currentMap)
    } else {
      await mapApi.create(currentMap)
    }
    ElMessage.success('保存成功')
    fetchData()
    resetForm()
  } finally { saving.value = false }
}

const handleDelete = async (data) => {
  try {
    await ElMessageBox.confirm(`确定删除地图"${data.name}"？`, '提示', { type: 'warning' })
    await mapApi.delete(data.id)
    ElMessage.success('删除成功')
    fetchData()
    if (currentMap.id === data.id) resetForm()
  } catch {}
}

onMounted(fetchData)
</script>

<style lang="scss" scoped>
.maps-layout {
  display: flex;
  gap: 20px;
  height: calc(100vh - 170px);
  min-height: 500px;
}

.tree-panel {
  width: 340px;
  flex-shrink: 0;
  display: flex;
  flex-direction: column;
}

.tree-container {
  flex: 1;
  overflow-y: auto;
  padding: 8px 0;
}

.tree-node {
  display: flex;
  align-items: center;
  justify-content: space-between;
  width: 100%;
  padding-right: 8px;

  .node-content {
    display: flex;
    align-items: center;
    gap: 8px;

    .node-icon { color: var(--primary-color); }
    .node-name { font-weight: 500; }
  }

  .node-actions {
    display: flex;
    gap: 4px;
    opacity: 0;
    transition: opacity 0.2s;

    .el-button {
      padding: 4px 6px;
      border-radius: 4px;
      
      &:first-child {
        background: var(--primary-color);
        color: white !important;
        
        &:hover {
          background: var(--primary-color-dark, #3a7bc8);
        }
      }
    }
  }

  &:hover .node-actions { opacity: 1; }
}

.edit-panel {
  flex: 1;
  overflow-y: auto;
}

.subtitle { font-size: 12px; color: var(--text-secondary); margin-top: 4px; }

.section-divider {
  margin: 24px 0 16px;
  border-bottom: 1px solid var(--border-light);
  position: relative;

  .divider-text {
    position: absolute;
    top: -10px;
    left: 0;
    background: white;
    padding-right: 12px;
    font-size: 14px;
    font-weight: 600;
    color: var(--primary-color);
  }
}

.event-selector {
  .event-hint {
    font-size: 12px;
    color: var(--text-muted);
    margin-top: 6px;
  }
}

.event-option {
  display: flex;
  justify-content: space-between;
  align-items: center;
  width: 100%;

  .event-name { flex: 1; }
}

.event-config-list {
  .event-config-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 10px 12px;
    background: var(--bg-secondary);
    border-radius: 8px;
    margin-bottom: 8px;

    .event-info {
      display: flex;
      align-items: center;
      gap: 6px;
      flex: 1;
      font-weight: 500;

      .el-icon { color: var(--warning-color); }
    }
  }
}

.empty-events {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 16px;
  background: var(--bg-secondary);
  border-radius: 8px;
  color: var(--text-muted);
  font-size: 13px;
}

.form-actions {
  margin-top: 32px;
  padding-top: 24px;
  border-top: 1px solid var(--border-light);
  display: flex;
  gap: 12px;
}

.empty-state {
  text-align: center;
  padding: 40px 20px;
  color: var(--text-muted);

  .empty-icon {
    font-size: 48px;
    margin-bottom: 12px;
    opacity: 0.5;
  }
  .empty-title {
    font-size: 16px;
    font-weight: 500;
    margin-bottom: 8px;
  }
  .empty-desc {
    font-size: 13px;
  }
}
</style>
