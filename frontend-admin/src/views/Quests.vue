<template>
  <div class="quests-page">
    <!-- 页面头部 -->
    <div class="page-header">
      <div class="header-content">
        <div class="header-icon">
          <el-icon><List /></el-icon>
        </div>
        <div class="header-text">
          <h2>任务系统</h2>
          <p>管理游戏中的主线、支线和日常任务</p>
        </div>
      </div>
      <div class="header-stats">
        <div class="stat-item main">
          <span class="stat-value">{{ list.filter(q => q.type === 'main').length }}</span>
          <span class="stat-label">主线任务</span>
        </div>
        <div class="stat-item side">
          <span class="stat-value">{{ list.filter(q => q.type === 'side').length }}</span>
          <span class="stat-label">支线任务</span>
        </div>
        <div class="stat-item daily">
          <span class="stat-value">{{ list.filter(q => q.type === 'daily').length }}</span>
          <span class="stat-label">日常任务</span>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-header">
        <span class="title">
          <el-icon><List /></el-icon>
          任务列表
        </span>
        <el-button type="primary" @click="handleAdd">
          <el-icon><Plus /></el-icon> 新增任务
        </el-button>
      </div>
      
      <div class="filter-bar">
        <div class="filter-group">
          <span class="filter-label">任务类型</span>
          <el-radio-group v-model="filterType" @change="fetchData" class="type-filter">
            <el-radio-button value="">
              <el-icon><Grid /></el-icon> 全部
            </el-radio-button>
            <el-radio-button value="main">
              <el-icon><Flag /></el-icon> 主线
            </el-radio-button>
            <el-radio-button value="side">
              <el-icon><Compass /></el-icon> 支线
            </el-radio-button>
            <el-radio-button value="daily">
              <el-icon><Clock /></el-icon> 日常
            </el-radio-button>
          </el-radio-group>
        </div>
      </div>

      <el-table :data="list" v-loading="loading" stripe class="quest-table">
        <el-table-column label="任务" min-width="280">
          <template #default="{ row }">
            <div class="quest-cell">
              <div class="quest-icon" :class="row.type">
                <el-icon v-if="row.type === 'main'"><Flag /></el-icon>
                <el-icon v-else-if="row.type === 'side'"><Compass /></el-icon>
                <el-icon v-else><Clock /></el-icon>
              </div>
              <div class="quest-info">
                <span class="quest-name">{{ row.name }}</span>
                <div class="quest-meta">
                  <el-tag size="small" :type="typeTagMap[row.type]">{{ typeNameMap[row.type] }}</el-tag>
                  <span class="level-badge">
                    <el-icon><Star /></el-icon>
                    Lv.{{ row.level_required || 1 }}
                  </span>
                </div>
              </div>
            </div>
          </template>
        </el-table-column>
        <el-table-column prop="description" label="任务描述" min-width="250" show-overflow-tooltip>
          <template #default="{ row }">
            <span v-if="row.description" class="quest-desc">{{ row.description }}</span>
            <span v-else class="text-muted">暂无描述</span>
          </template>
        </el-table-column>
        <el-table-column label="完成条件" width="150">
          <template #default="{ row }">
            <el-tag v-if="row.conditions?.length" size="small" type="info">
              {{ row.conditions.length }} 个条件
            </el-tag>
            <span v-else class="text-muted">无条件</span>
          </template>
        </el-table-column>
        <el-table-column label="任务奖励" width="150">
          <template #default="{ row }">
            <div class="reward-preview" v-if="row.rewards && Object.keys(row.rewards).length">
              <span v-if="row.rewards.exp" class="reward-item exp">
                <el-icon><TrendCharts /></el-icon>
                {{ row.rewards.exp }}
              </span>
              <span v-if="row.rewards.gold" class="reward-item gold">
                <el-icon><Coin /></el-icon>
                {{ row.rewards.gold }}
              </span>
            </div>
            <span v-else class="text-muted">无奖励</span>
          </template>
        </el-table-column>
        <el-table-column label="操作" fixed="right" width="120">
          <template #default="{ row }">
            <el-button type="primary" link @click="handleEdit(row)">编辑</el-button>
            <el-popconfirm title="确定删除该任务？" @confirm="handleDelete(row.id)">
              <template #reference>
                <el-button type="danger" link>删除</el-button>
              </template>
            </el-popconfirm>
          </template>
        </el-table-column>
      </el-table>
    </div>
  </div>

  <el-dialog v-model="dialogVisible" :title="form.id ? '编辑任务' : '新增任务'" width="720px" class="modern-dialog">
    <el-form ref="formRef" :model="form" :rules="rules" label-width="100px" class="modern-form">
      <div class="form-section">
        <div class="section-title">基本信息</div>
        <el-form-item label="任务名称" prop="name">
          <el-input v-model="form.name" placeholder="请输入任务名称">
            <template #prefix>
              <el-icon><List /></el-icon>
            </template>
          </el-input>
        </el-form-item>
        <el-form-item label="任务类型" prop="type">
          <el-radio-group v-model="form.type" class="type-radio">
            <el-radio-button value="main">
              <el-icon><Flag /></el-icon> 主线任务
            </el-radio-button>
            <el-radio-button value="side">
              <el-icon><Compass /></el-icon> 支线任务
            </el-radio-button>
            <el-radio-button value="daily">
              <el-icon><Clock /></el-icon> 日常任务
            </el-radio-button>
          </el-radio-group>
        </el-form-item>
        <el-row :gutter="16">
          <el-col :span="12">
            <el-form-item label="等级要求">
              <el-input-number v-model="form.level_required" :min="1" style="width: 100%" />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="排序权重">
              <el-input-number v-model="form.sort_order" :min="0" style="width: 100%" />
            </el-form-item>
          </el-col>
        </el-row>
        <el-form-item label="任务描述">
          <el-input v-model="form.description" type="textarea" :rows="3" placeholder="任务背景和目标描述" />
        </el-form-item>
      </div>

      <div class="form-section">
        <div class="section-title">完成条件</div>
        <el-form-item label="条件配置">
          <el-input v-model="conditionsText" type="textarea" :rows="4" placeholder='JSON格式，如: [{"type":"kill","target":"wolf","count":5}]' />
          <div class="form-tip">
            支持的条件类型: kill(击杀), collect(收集), talk(对话), reach(到达)
          </div>
        </el-form-item>
      </div>

      <div class="form-section">
        <div class="section-title">任务奖励</div>
        <el-form-item label="奖励配置">
          <el-input v-model="rewardsText" type="textarea" :rows="4" placeholder='JSON格式，如: {"exp":100,"gold":50,"items":[{"id":1,"count":2}]}' />
          <div class="form-tip">
            可配置经验值(exp)、金币(gold)、物品(items)等奖励
          </div>
        </el-form-item>
      </div>
    </el-form>
    <template #footer>
      <el-button @click="dialogVisible = false">取消</el-button>
      <el-button type="primary" @click="submitForm" :loading="saving">
        <el-icon><Check /></el-icon> 保存任务
      </el-button>
    </template>
  </el-dialog>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { questApi } from '@/api'
import { ElMessage } from 'element-plus'
import { List, Plus, Edit, Delete, Grid, Flag, Compass, Clock, Star, TrendCharts, Coin, Check } from '@element-plus/icons-vue'

const loading = ref(false)
const saving = ref(false)
const list = ref([])
const filterType = ref('')
const dialogVisible = ref(false)
const formRef = ref()

const typeNameMap = { main: '主线', side: '支线', daily: '日常' }
const typeTagMap = { main: 'danger', side: 'warning', daily: 'info' }

const defaultForm = { id: 0, name: '', type: 'main', level_required: 1, description: '', conditions: [], rewards: {}, sort_order: 0 }
const form = reactive({ ...defaultForm })
const rules = {
  name: [{ required: true, message: '请输入任务名称', trigger: 'blur' }]
}

const conditionsText = computed({
  get: () => form.conditions ? JSON.stringify(form.conditions, null, 2) : '',
  set: val => { try { form.conditions = JSON.parse(val) } catch {} }
})

const rewardsText = computed({
  get: () => form.rewards ? JSON.stringify(form.rewards, null, 2) : '',
  set: val => { try { form.rewards = JSON.parse(val) } catch {} }
})

const fetchData = async () => {
  loading.value = true
  try {
    const res = await questApi.list({ type: filterType.value || undefined })
    list.value = res.data
  } finally {
    loading.value = false
  }
}

const handleAdd = () => {
  Object.assign(form, { ...defaultForm, conditions: [], rewards: {} })
  dialogVisible.value = true
}

const handleEdit = (row) => {
  Object.assign(form, { ...row, conditions: row.conditions || [], rewards: row.rewards || {} })
  dialogVisible.value = true
}

const submitForm = async () => {
  await formRef.value.validate()
  saving.value = true
  try {
    if (form.id) {
      await questApi.update(form.id, form)
    } else {
      await questApi.create(form)
    }
    ElMessage.success('保存成功')
    dialogVisible.value = false
    fetchData()
  } finally {
    saving.value = false
  }
}

const handleDelete = async (id) => {
  await questApi.delete(id)
  ElMessage.success('删除成功')
  fetchData()
}

onMounted(fetchData)
</script>

<style scoped lang="scss">
.quests-page {
  .page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 24px;
    background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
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
        h2 {
          margin: 0 0 4px 0;
          font-size: 22px;
          font-weight: 600;
        }
        p {
          margin: 0;
          opacity: 0.85;
          font-size: 14px;
        }
      }
    }

    .header-stats {
      display: flex;
      gap: 32px;

      .stat-item {
        text-align: center;
        padding: 8px 16px;
        background: rgba(255, 255, 255, 0.15);
        border-radius: 10px;

        .stat-value {
          display: block;
          font-size: 24px;
          font-weight: 700;
        }
        .stat-label {
          font-size: 12px;
          opacity: 0.9;
        }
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

    .type-filter {
      :deep(.el-radio-button__inner) {
        display: flex;
        align-items: center;
        gap: 4px;
      }
    }
  }

  .quest-cell {
    display: flex;
    align-items: center;
    gap: 12px;

    .quest-icon {
      width: 44px;
      height: 44px;
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 20px;

      &.main {
        background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
        color: white;
      }
      &.side {
        background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
        color: white;
      }
      &.daily {
        background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
        color: white;
      }
    }

    .quest-info {
      display: flex;
      flex-direction: column;
      gap: 6px;

      .quest-name {
        font-weight: 500;
        color: var(--text-primary);
      }

      .quest-meta {
        display: flex;
        align-items: center;
        gap: 8px;

        .level-badge {
          display: flex;
          align-items: center;
          gap: 2px;
          font-size: 12px;
          color: var(--text-secondary);
        }
      }
    }
  }

  .quest-desc {
    color: var(--text-secondary);
    font-size: 13px;
  }

  .reward-preview {
    display: flex;
    flex-direction: column;
    gap: 4px;

    .reward-item {
      display: flex;
      align-items: center;
      gap: 4px;
      font-size: 13px;

      &.exp {
        color: #10b981;
      }
      &.gold {
        color: #f59e0b;
      }
    }
  }

  .text-muted {
    color: var(--text-muted);
    font-size: 13px;
  }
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

  .form-tip {
    font-size: 12px;
    color: var(--text-secondary);
    margin-top: 6px;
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
}
</style>
