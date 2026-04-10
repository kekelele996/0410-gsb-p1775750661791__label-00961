<template>
  <div class="page-container">
    <div class="card">
      <div class="card-header">
        <div>
          <div class="title">
            <span class="icon primary"><el-icon><Calendar /></el-icon></span>
            公共事件
          </div>
          <div class="subtitle">管理游戏中的公共事件和触发条件</div>
        </div>
        <div class="actions">
          <el-button type="primary" @click="showModal = true">
            <el-icon><Plus /></el-icon> 新建事件
          </el-button>
        </div>
      </div>

      <el-table :data="events" v-loading="loading" stripe style="width: 100%">
        <el-table-column prop="id" label="ID" width="70" align="center" />
        <el-table-column prop="name" label="事件名称" min-width="150" />
        <el-table-column prop="code" label="事件代码" min-width="150">
          <template #default="{ row }">
            <code class="code-text">{{ row.code }}</code>
          </template>
        </el-table-column>
        <el-table-column prop="trigger_type" label="触发类型" width="100" align="center">
          <template #default="{ row }">
            <el-tag :type="getTriggerTypeTag(row.trigger_type)" size="small">
              {{ getTriggerTypeLabel(row.trigger_type) }}
            </el-tag>
          </template>
        </el-table-column>
        <el-table-column prop="trigger_condition" label="触发条件" min-width="150">
          <template #default="{ row }">
            {{ row.trigger_condition || '—' }}
          </template>
        </el-table-column>
        <el-table-column prop="status" label="状态" width="80" align="center">
          <template #default="{ row }">
            <el-tag :type="row.status ? 'success' : 'danger'" size="small">
              {{ row.status ? '启用' : '禁用' }}
            </el-tag>
          </template>
        </el-table-column>
        <el-table-column label="操作" width="140" align="center" fixed="right">
          <template #default="{ row }">
            <el-button type="primary" link @click="editEvent(row)">编辑</el-button>
            <el-popconfirm :title="`确定删除事件 '${row.name}' 吗？`" @confirm="deleteEvent(row)">
              <template #reference>
                <el-button type="danger" link>删除</el-button>
              </template>
            </el-popconfirm>
          </template>
        </el-table-column>
      </el-table>
    </div>

    <!-- 新建/编辑弹窗 -->
    <el-dialog v-model="showModal" :title="editingEvent ? '编辑事件' : '新建事件'" width="700px" @close="closeModal">
      <el-form :model="form" label-width="100px" label-position="top">
        <el-row :gutter="16">
          <el-col :span="12">
            <el-form-item label="事件名称" required>
              <el-input v-model="form.name" placeholder="如：新手引导" />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="事件代码" required>
              <el-input v-model="form.code" placeholder="如：newbie_guide" />
            </el-form-item>
          </el-col>
        </el-row>

        <el-row :gutter="16">
          <el-col :span="12">
            <el-form-item label="触发类型">
              <el-select v-model="form.trigger_type" style="width: 100%">
                <el-option value="manual" label="手动触发" />
                <el-option value="auto" label="自动触发" />
                <el-option value="condition" label="条件触发" />
              </el-select>
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="触发条件">
              <el-input v-model="form.trigger_condition" placeholder="如：player.level >= 5" />
            </el-form-item>
          </el-col>
        </el-row>

        <el-form-item label="执行条件 (JSON)">
          <el-input v-model="form.conditions_json" type="textarea" :rows="3" placeholder='[{"type": "level", "value": 5}]' />
        </el-form-item>

        <el-form-item label="执行动作 (JSON)">
          <el-input v-model="form.actions_json" type="textarea" :rows="4" placeholder='[{"type": "give_item", "item_code": "small_hp_potion", "quantity": 5}]' />
          <div class="form-help">
            支持的动作类型：give_item(赠送物品), give_gold(赠送金币), give_exp(赠送经验), 
            teleport(传送), start_battle(开始战斗), show_dialog(显示对话)
          </div>
        </el-form-item>

        <el-row :gutter="16">
          <el-col :span="12">
            <el-form-item label="描述">
              <el-input v-model="form.description" placeholder="事件描述" />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="状态">
              <el-select v-model="form.status" style="width: 100%">
                <el-option :value="1" label="启用" />
                <el-option :value="0" label="禁用" />
              </el-select>
            </el-form-item>
          </el-col>
        </el-row>
      </el-form>
      <template #footer>
        <el-button @click="closeModal">取消</el-button>
        <el-button type="primary" @click="saveEvent" :loading="saving">保存</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { eventApi as api } from '@/api'
import { ElMessage } from 'element-plus'
import { Calendar, Plus } from '@element-plus/icons-vue'

const events = ref([])
const loading = ref(false)
const showModal = ref(false)
const editingEvent = ref(null)
const saving = ref(false)

const form = ref({
  name: '',
  code: '',
  trigger_type: 'manual',
  trigger_condition: '',
  conditions_json: '',
  actions_json: '',
  description: '',
  status: 1
})

onMounted(() => {
  loadEvents()
})

async function loadEvents() {
  loading.value = true
  try {
    const res = await api.list()
    events.value = res.data || []
  } catch (e) {
    console.error('加载事件失败', e)
  } finally {
    loading.value = false
  }
}

function getTriggerTypeLabel(type) {
  const labels = { manual: '手动', auto: '自动', condition: '条件' }
  return labels[type] || type
}

function getTriggerTypeTag(type) {
  const tags = { manual: 'info', auto: 'success', condition: 'warning' }
  return tags[type] || 'info'
}

function editEvent(event) {
  editingEvent.value = event
  form.value = {
    name: event.name,
    code: event.code,
    trigger_type: event.trigger_type || 'manual',
    trigger_condition: event.trigger_condition || '',
    conditions_json: event.conditions_json ? JSON.stringify(event.conditions_json, null, 2) : '',
    actions_json: event.actions_json ? JSON.stringify(event.actions_json, null, 2) : '',
    description: event.description || '',
    status: event.status
  }
  showModal.value = true
}

function closeModal() {
  showModal.value = false
  editingEvent.value = null
  form.value = {
    name: '',
    code: '',
    trigger_type: 'manual',
    trigger_condition: '',
    conditions_json: '',
    actions_json: '',
    description: '',
    status: 1
  }
}

async function saveEvent() {
  if (!form.value.name || !form.value.code) {
    ElMessage.warning('请填写事件名称和代码')
    return
  }

  saving.value = true
  try {
    const data = { ...form.value }
    
    if (form.value.conditions_json) {
      try {
        data.conditions_json = JSON.parse(form.value.conditions_json)
      } catch {
        ElMessage.error('执行条件 JSON 格式错误')
        return
      }
    } else {
      data.conditions_json = null
    }
    
    if (form.value.actions_json) {
      try {
        data.actions_json = JSON.parse(form.value.actions_json)
      } catch {
        ElMessage.error('执行动作 JSON 格式错误')
        return
      }
    } else {
      data.actions_json = null
    }

    if (editingEvent.value) {
      await api.update(editingEvent.value.id, data)
    } else {
      await api.create(data)
    }
    ElMessage.success('保存成功')
    closeModal()
    loadEvents()
  } catch (e) {
    ElMessage.error('保存失败: ' + e.message)
  } finally {
    saving.value = false
  }
}

async function deleteEvent(event) {
  try {
    await api.delete(event.id)
    ElMessage.success('删除成功')
    loadEvents()
  } catch (e) {
    ElMessage.error('删除失败: ' + e.message)
  }
}
</script>

<style lang="scss" scoped>
.subtitle {
  font-size: 13px;
  color: var(--text-secondary);
  margin-top: 4px;
}

.code-text {
  font-family: 'JetBrains Mono', monospace;
  font-size: 12px;
  background: var(--bg-secondary);
  padding: 2px 6px;
  border-radius: 4px;
  color: var(--primary-color);
}

.form-help {
  font-size: 12px;
  color: var(--text-secondary);
  margin-top: 6px;
  line-height: 1.5;
}
</style>
