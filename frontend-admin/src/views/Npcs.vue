<template>
  <div class="npcs-page">
    <!-- 页面头部 -->
    <div class="page-header">
      <div class="header-content">
        <div class="header-icon">
          <el-icon><User /></el-icon>
        </div>
        <div class="header-text">
          <h2>电脑人物</h2>
          <p>管理游戏中的NPC、怪物和Boss角色</p>
        </div>
      </div>
      <div class="header-stats">
        <div class="stat-item">
          <span class="stat-value">{{ list.filter(n => n.type === 'npc').length }}</span>
          <span class="stat-label">NPC</span>
        </div>
        <div class="stat-item">
          <span class="stat-value">{{ list.filter(n => n.type === 'monster').length }}</span>
          <span class="stat-label">怪物</span>
        </div>
        <div class="stat-item">
          <span class="stat-value">{{ list.filter(n => n.type === 'boss').length }}</span>
          <span class="stat-label">Boss</span>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-header">
        <span class="title">
          <el-icon><User /></el-icon>
          角色列表
        </span>
        <el-button type="primary" @click="handleAdd">
          <el-icon><Plus /></el-icon> 新增角色
        </el-button>
      </div>
      
      <div class="filter-bar">
        <div class="filter-group">
          <span class="filter-label">类型筛选</span>
          <el-radio-group v-model="filterType" @change="fetchData" class="type-filter">
            <el-radio-button value="">
              <el-icon><Grid /></el-icon> 全部
            </el-radio-button>
            <el-radio-button value="npc">
              <el-icon><ChatDotRound /></el-icon> NPC
            </el-radio-button>
            <el-radio-button value="monster">
              <el-icon><Aim /></el-icon> 怪物
            </el-radio-button>
            <el-radio-button value="boss">
              <el-icon><Trophy /></el-icon> Boss
            </el-radio-button>
          </el-radio-group>
        </div>
        <div class="filter-group">
          <span class="filter-label">地图筛选</span>
          <el-select v-model="filterMapId" placeholder="选择地图" clearable style="width: 200px" @change="fetchData">
            <el-option v-for="m in maps" :key="m.id" :label="m.name" :value="m.id" />
          </el-select>
        </div>
      </div>

      <el-table :data="list" v-loading="loading" stripe class="npc-table">
        <el-table-column label="角色" min-width="200">
          <template #default="{ row }">
            <div class="npc-cell">
              <div class="npc-avatar" :class="row.type">
                <el-icon v-if="row.type === 'npc'"><ChatDotRound /></el-icon>
                <el-icon v-else-if="row.type === 'monster'"><Aim /></el-icon>
                <el-icon v-else><Trophy /></el-icon>
              </div>
              <div class="npc-info">
                <span class="npc-name">{{ row.name }}</span>
                <el-tag size="small" :type="typeTagMap[row.type]" class="npc-type">
                  {{ typeNameMap[row.type] }}
                </el-tag>
              </div>
            </div>
          </template>
        </el-table-column>
        <el-table-column prop="map_name" label="所在地图" width="150">
          <template #default="{ row }">
            <div class="map-cell" v-if="row.map_name">
              <el-icon><MapLocation /></el-icon>
              <span>{{ row.map_name }}</span>
            </div>
            <span v-else class="text-muted">未设置</span>
          </template>
        </el-table-column>
        <el-table-column label="属性" min-width="220">
          <template #default="{ row }">
            <div class="attr-tags" v-if="row.attributes && Object.keys(row.attributes).length">
              <el-tag v-for="(v, k) in row.attributes" :key="k" size="small" type="info" class="attr-tag">
                <span class="attr-key">{{ k }}</span>
                <span class="attr-value">{{ v }}</span>
              </el-tag>
            </div>
            <span v-else class="text-muted">无属性</span>
          </template>
        </el-table-column>
        <el-table-column label="关联事件" width="120">
          <template #default="{ row }">
            <el-tag v-if="row.events?.length" size="small" type="warning">
              {{ row.events.length }} 个事件
            </el-tag>
            <span v-else class="text-muted">无</span>
          </template>
        </el-table-column>
        <el-table-column label="操作" fixed="right" width="120">
          <template #default="{ row }">
            <el-button type="primary" link @click="handleEdit(row)">编辑</el-button>
            <el-popconfirm title="确定删除该角色？" @confirm="handleDelete(row.id)">
              <template #reference>
                <el-button type="danger" link>删除</el-button>
              </template>
            </el-popconfirm>
          </template>
        </el-table-column>
      </el-table>
    </div>

    <el-dialog v-model="dialogVisible" :title="form.id ? '编辑角色' : '新增角色'" width="800px" class="modern-dialog">
    <el-form ref="formRef" :model="form" :rules="rules" label-width="100px" class="modern-form">
      <div class="form-section">
        <div class="section-title">基本信息</div>
        <el-row :gutter="16">
          <el-col :span="12">
            <el-form-item label="角色名称" prop="name">
              <el-input v-model="form.name" placeholder="如: 村长, 野狼">
                <template #prefix>
                  <el-icon><User /></el-icon>
                </template>
              </el-input>
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="角色类型" prop="type">
              <el-radio-group v-model="form.type" class="type-radio">
                <el-radio-button value="npc">
                  <el-icon><ChatDotRound /></el-icon> NPC
                </el-radio-button>
                <el-radio-button value="monster">
                  <el-icon><Aim /></el-icon> 怪物
                </el-radio-button>
                <el-radio-button value="boss">
                  <el-icon><Trophy /></el-icon> Boss
                </el-radio-button>
              </el-radio-group>
            </el-form-item>
          </el-col>
        </el-row>
        <el-form-item label="所在地图">
          <el-tree-select
            v-model="form.map_id"
            :data="mapTree"
            :props="{ label: 'name', children: 'children', value: 'id' }"
            placeholder="选择所在地图"
            clearable
            check-strictly
            style="width: 100%"
          />
        </el-form-item>
        <el-form-item label="描述">
          <el-input v-model="form.description" type="textarea" :rows="2" placeholder="角色的背景故事或特点" />
        </el-form-item>
      </div>

      <!-- 战斗属性（怪物/Boss） -->
      <div class="form-section" v-if="form.type !== 'npc'">
        <div class="section-title">战斗属性</div>
        <div class="battle-stats">
          <div class="stat-card">
            <div class="stat-label">生命值</div>
            <el-input-number v-model="formAttrs.hp" :min="1" controls-position="right" />
          </div>
          <div class="stat-card">
            <div class="stat-label">攻击力</div>
            <el-input-number v-model="formAttrs.attack" :min="0" controls-position="right" />
          </div>
          <div class="stat-card">
            <div class="stat-label">防御力</div>
            <el-input-number v-model="formAttrs.defense" :min="0" controls-position="right" />
          </div>
          <div class="stat-card">
            <div class="stat-label">经验值</div>
            <el-input-number v-model="formAttrs.exp" :min="0" controls-position="right" />
          </div>
        </div>
        <el-row :gutter="16" style="margin-top: 16px;">
          <el-col :span="12">
            <el-form-item label="重生时间(秒)">
              <el-input-number v-model="form.respawn_time" :min="0" style="width: 100%" controls-position="right" />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="排序权重">
              <el-input-number v-model="form.sort_order" :min="0" style="width: 100%" controls-position="right" />
            </el-form-item>
          </el-col>
        </el-row>
        
        <!-- 掉落物品选择器 -->
        <div class="drops-section">
          <div class="drops-header">
            <span class="drops-title">掉落物品</span>
            <el-button type="primary" size="small" @click="addDrop">
              <el-icon><Plus /></el-icon> 添加掉落
            </el-button>
          </div>
          <div class="drops-list" v-if="form.drops?.length">
            <div v-for="(drop, i) in form.drops" :key="i" class="drop-item">
              <div class="drop-item-main">
                <el-select v-model="drop.item_id" placeholder="选择物品" filterable>
                  <el-option v-for="item in items" :key="item.id" :label="item.name" :value="item.id" />
                </el-select>
                <div class="drop-rate">
                  <span class="rate-label">概率</span>
                  <el-input-number v-model="drop.rate" :min="0" :max="100" :step="5" size="small" controls-position="right" />
                  <span class="rate-unit">%</span>
                </div>
              </div>
              <div class="drop-item-range">
                <span class="range-label">数量</span>
                <el-input-number v-model="drop.min" :min="1" size="small" controls-position="right" />
                <span class="range-sep">~</span>
                <el-input-number v-model="drop.max" :min="1" size="small" controls-position="right" />
                <el-button type="danger" size="small" @click="removeDrop(i)">
                  <el-icon><Delete /></el-icon>
                </el-button>
              </div>
            </div>
          </div>
          <div class="drops-empty" v-else>
            <el-icon><Box /></el-icon>
            <span>暂无掉落物品，点击上方按钮添加</span>
          </div>
        </div>
      </div>

      <!-- NPC对话配置 -->
      <div class="form-section" v-if="form.type === 'npc'">
        <div class="section-title">对话配置</div>
        <el-form-item label="问候语">
          <el-input v-model="formDialog.greeting" placeholder="NPC见面时说的话" />
        </el-form-item>
        <el-row :gutter="16">
          <el-col :span="8">
            <el-form-item label="是否商店">
              <el-switch v-model="formDialog.shop" />
            </el-form-item>
          </el-col>
          <el-col :span="16">
            <el-form-item label="任务提示" v-if="formDialog.quest !== undefined">
              <el-input v-model="formDialog.quest" placeholder="任务相关对话" />
            </el-form-item>
          </el-col>
        </el-row>
      </div>

      <!-- 公共事件关联 -->
      <div class="form-section">
        <div class="section-title">关联公共事件</div>
        <el-form-item label="触发事件">
          <el-select
            v-model="selectedEventIds"
            multiple
            placeholder="选择与该角色交互时触发的事件"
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
                <span>{{ event.name }}</span>
                <el-tag size="small" type="info">{{ event.trigger_type }}</el-tag>
              </div>
            </el-option>
          </el-select>
        </el-form-item>

        <div class="event-config-list" v-if="form.events?.length">
          <div v-for="(evt, i) in form.events" :key="i" class="event-config-item">
            <div class="event-info">
              <el-icon><Lightning /></el-icon>
              <span>{{ getEventName(evt.event_id) || `事件#${evt.event_id}` }}</span>
            </div>
            <el-select v-model="evt.trigger" size="small" placeholder="触发时机" style="width: 140px">
              <el-option value="talk" label="对话时" />
              <el-option value="battle_start" label="战斗开始" />
              <el-option value="battle_end" label="战斗结束" />
              <el-option value="defeat" label="被击败时" />
            </el-select>
            <el-button type="danger" link size="small" @click="removeEvent(i)">
              <el-icon><Delete /></el-icon>
            </el-button>
          </div>
        </div>
      </div>
    </el-form>
    <template #footer>
      <el-button @click="dialogVisible = false">取消</el-button>
      <el-button type="primary" @click="submitForm" :loading="saving">
        <el-icon><Check /></el-icon> 保存角色
      </el-button>
    </template>
  </el-dialog>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted, watch } from 'vue'
import { npcApi, mapApi, eventApi, itemApi } from '@/api'
import { ElMessage } from 'element-plus'
import { User, Plus, Edit, Delete, Grid, ChatDotRound, Aim, Trophy, MapLocation, Check, Lightning, Box } from '@element-plus/icons-vue'

const loading = ref(false)
const saving = ref(false)
const list = ref([])
const maps = ref([])
const mapTree = ref([])
const publicEvents = ref([])
const items = ref([])
const filterType = ref('')
const filterMapId = ref(null)
const dialogVisible = ref(false)
const formRef = ref()
const selectedEventIds = ref([])

const typeNameMap = { npc: 'NPC', monster: '怪物', boss: 'Boss' }
const typeTagMap = { npc: 'success', monster: 'warning', boss: 'danger' }

const defaultForm = { 
  id: 0, name: '', type: 'npc', map_id: null, description: '', 
  attributes: null, dialog: null, events: [], drops: [], 
  respawn_time: 0, sort_order: 0 
}
const form = reactive({ ...defaultForm })
const rules = {
  name: [{ required: true, message: '请输入名称', trigger: 'blur' }],
  type: [{ required: true, message: '请选择类型', trigger: 'change' }]
}

// 属性表单（用于怪物/Boss）
const formAttrs = reactive({ hp: 100, attack: 10, defense: 5, exp: 10 })

// 对话表单（用于NPC）
const formDialog = reactive({ greeting: '', shop: false, quest: '' })

// 同步属性到form
watch(formAttrs, () => {
  if (form.type !== 'npc') {
    form.attributes = { ...formAttrs }
  }
}, { deep: true })

// 同步对话到form
watch(formDialog, () => {
  if (form.type === 'npc') {
    form.dialog = { ...formDialog }
  }
}, { deep: true })

// 事件选择处理
const updateEventsFromSelection = (ids) => {
  const existingEvents = form.events || []
  const existingIds = existingEvents.map(e => e.event_id)
  
  for (const id of ids) {
    if (!existingIds.includes(id)) {
      existingEvents.push({ event_id: id, trigger: form.type === 'npc' ? 'talk' : 'defeat' })
    }
  }
  
  form.events = existingEvents.filter(e => ids.includes(e.event_id))
}

const getEventName = (eventId) => {
  const event = publicEvents.value.find(e => e.id === eventId)
  return event?.name
}

const removeEvent = (index) => {
  form.events.splice(index, 1)
  selectedEventIds.value = form.events.map(e => e.event_id)
}

// 掉落物品管理
const addDrop = () => {
  if (!form.drops) form.drops = []
  form.drops.push({ item_id: null, rate: 50, min: 1, max: 1 })
}

const removeDrop = (index) => {
  form.drops.splice(index, 1)
}

const fetchMaps = async () => {
  try {
    const [listRes, treeRes] = await Promise.all([
      mapApi.list(),
      mapApi.tree()
    ])
    maps.value = listRes.data || []
    mapTree.value = treeRes.data || []
  } catch (e) {
    console.error('加载地图失败', e)
  }
}

const fetchEvents = async () => {
  try {
    const res = await eventApi.list()
    publicEvents.value = res.data || []
  } catch (e) {
    console.error('加载事件失败', e)
  }
}

const fetchItems = async () => {
  try {
    const res = await itemApi.list()
    items.value = res.data || []
  } catch (e) {
    console.error('加载物品失败', e)
  }
}

const fetchData = async () => {
  loading.value = true
  try {
    const res = await npcApi.list({
      type: filterType.value || undefined,
      map_id: filterMapId.value || undefined
    })
    list.value = res.data || []
  } catch (e) {
    console.error('加载NPC失败', e)
  } finally {
    loading.value = false
  }
}

const handleAdd = () => {
  Object.assign(form, { ...defaultForm, events: [], drops: [] })
  Object.assign(formAttrs, { hp: 100, attack: 10, defense: 5, exp: 10 })
  Object.assign(formDialog, { greeting: '', shop: false, quest: '' })
  selectedEventIds.value = []
  dialogVisible.value = true
}

const handleEdit = (row) => {
  // 转换drops格式：后端返回的是item，前端使用item_id
  const drops = Array.isArray(row.drops) ? row.drops.map(d => ({
    item_id: d.item || d.item_id,
    rate: d.rate || 0,
    min: d.min || 1,
    max: d.max || 1
  })) : []
  
  // 确保events是数组
  const events = Array.isArray(row.events) ? row.events : []
  
  Object.assign(form, {
    ...row,
    attributes: row.attributes || null,
    dialog: row.dialog || null,
    events: events,
    drops: drops
  })
  
  // 填充属性表单
  if (row.attributes) {
    Object.assign(formAttrs, row.attributes)
  }
  
  // 填充对话表单
  if (row.dialog) {
    Object.assign(formDialog, row.dialog)
  }
  
  selectedEventIds.value = events.map(e => e.event_id)
  dialogVisible.value = true
}

const submitForm = async () => {
  await formRef.value.validate()
  saving.value = true
  try {
    // 根据类型设置属性
    if (form.type !== 'npc') {
      form.attributes = { ...formAttrs }
      form.dialog = null
    } else {
      form.dialog = { ...formDialog }
      form.attributes = null
    }
    
    if (form.id) {
      await npcApi.update(form.id, form)
    } else {
      await npcApi.create(form)
    }
    ElMessage.success('保存成功')
    dialogVisible.value = false
    fetchData()
  } finally {
    saving.value = false
  }
}

const handleDelete = async (id) => {
  await npcApi.delete(id)
  ElMessage.success('删除成功')
  fetchData()
}

onMounted(() => {
  fetchMaps()
  fetchEvents()
  fetchItems()
  fetchData()
})
</script>

<style scoped lang="scss">
.npcs-page {
  .page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 24px;
    background: linear-gradient(135deg, #10b981 0%, #059669 100%);
    border-radius: 16px;
    margin-bottom: 24px;
    color: white;

    .header-content {
      display: flex;
      align-items: center;
      gap: 16px;

      .header-icon {
        width: 56px;
        height: 56px;
        background: rgba(255, 255, 255, 0.2);
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 28px;
      }

      .header-text {
        h2 { margin: 0 0 4px 0; font-size: 22px; font-weight: 600; }
        p { margin: 0; opacity: 0.85; font-size: 14px; }
      }
    }

    .header-stats {
      display: flex;
      gap: 32px;

      .stat-item {
        text-align: center;
        .stat-value { display: block; font-size: 28px; font-weight: 700; }
        .stat-label { font-size: 13px; opacity: 0.85; }
      }
    }
  }

  .filter-bar {
    display: flex;
    gap: 24px;
    padding: 16px 20px;
    background: var(--bg-secondary);
    border-radius: 10px;
    margin: 0 20px 16px;

    .filter-group {
      display: flex;
      align-items: center;
      gap: 12px;

      .filter-label {
        font-size: 13px;
        color: var(--text-secondary);
        white-space: nowrap;
      }
    }
  }

  .npc-cell {
    display: flex;
    align-items: center;
    gap: 12px;

    .npc-avatar {
      width: 44px;
      height: 44px;
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 20px;

      &.npc { background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white; }
      &.monster { background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color: white; }
      &.boss { background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); color: white; }
    }

    .npc-info {
      display: flex;
      flex-direction: column;
      gap: 4px;
      .npc-name { font-weight: 500; color: var(--text-primary); }
    }
  }

  .map-cell {
    display: flex;
    align-items: center;
    gap: 6px;
    color: var(--text-secondary);
    font-size: 13px;
  }

  .attr-tags {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;

    .attr-tag {
      .attr-key { color: var(--text-secondary); margin-right: 4px; }
      .attr-value { font-weight: 600; color: var(--primary-color); }
    }
  }

  .text-muted { color: var(--text-muted); font-size: 13px; }
}

.modern-dialog {
  .form-section {
    margin-bottom: 24px;
    padding-bottom: 20px;
    border-bottom: 1px solid var(--border-color);

    &:last-child {
      margin-bottom: 0;
      padding-bottom: 0;
      border-bottom: none;
    }

    .section-title {
      font-size: 14px;
      font-weight: 600;
      color: var(--text-primary);
      margin-bottom: 16px;
      padding-left: 10px;
      border-left: 3px solid var(--primary-color);
    }
  }

  .type-radio {
    width: 100%;
    display: flex;

    .el-radio-button {
      flex: 1;

      :deep(.el-radio-button__inner) {
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 4px;
      }
    }
  }

  .drops-config {
    .drop-item {
      display: flex;
      align-items: center;
      gap: 8px;
      margin-bottom: 8px;
      padding: 8px 12px;
      background: var(--bg-secondary);
      border-radius: 6px;
    }
  }

  .battle-stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 16px;
    
    .stat-card {
      background: var(--bg-secondary);
      border-radius: 10px;
      padding: 16px;
      text-align: center;
      
      .stat-label {
        font-size: 13px;
        color: var(--text-secondary);
        margin-bottom: 10px;
      }
      
      .el-input-number {
        width: 100%;
      }
    }
  }
  
  .drops-section {
    margin-top: 20px;
    
    .drops-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 12px;
      
      .drops-title {
        font-size: 13px;
        font-weight: 500;
        color: var(--text-primary);
      }
    }
    
    .drops-list {
      .drop-item {
        background: var(--bg-secondary);
        border-radius: 10px;
        padding: 14px 16px;
        margin-bottom: 10px;
        
        .drop-item-main {
          display: flex;
          align-items: center;
          gap: 16px;
          margin-bottom: 12px;
          
          .el-select {
            flex: 1;
          }
          
          .drop-rate {
            display: flex;
            align-items: center;
            gap: 8px;
            
            .rate-label {
              font-size: 12px;
              color: var(--text-secondary);
            }
            
            .el-input-number {
              width: 80px;
            }
            
            .rate-unit {
              font-size: 13px;
              color: var(--text-secondary);
            }
          }
        }
        
        .drop-item-range {
          display: flex;
          align-items: center;
          gap: 10px;
          padding-top: 12px;
          border-top: 1px dashed var(--border-color);
          
          .range-label {
            font-size: 12px;
            color: var(--text-secondary);
          }
          
          .el-input-number {
            width: 80px;
          }
          
          .range-sep {
            color: var(--text-secondary);
          }
          
          .el-button {
            margin-left: auto;
          }
        }
      }
    }
    
    .drops-empty {
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      gap: 10px;
      padding: 32px;
      background: var(--bg-secondary);
      border-radius: 10px;
      border: 2px dashed var(--border-color);
      color: var(--text-secondary);
      font-size: 13px;
      
      .el-icon {
        font-size: 28px;
      }
    }
  }

  .event-option {
    display: flex;
    justify-content: space-between;
    align-items: center;
    width: 100%;
  }

  .event-config-list {
    margin-top: 12px;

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
}
</style>
