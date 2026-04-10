<template>
  <div class="equipment-page">
    <!-- 页面头部 -->
    <div class="page-header">
      <div class="header-content">
        <div class="header-icon">
          <el-icon><Medal /></el-icon>
        </div>
        <div class="header-text">
          <h2>装备类别</h2>
          <p>管理游戏中的武器和防具分类</p>
        </div>
      </div>
      <div class="header-stats">
        <div class="stat-item weapon">
          <span class="stat-value">{{ list.filter(e => e.type === 'weapon').length }}</span>
          <span class="stat-label">武器类别</span>
        </div>
        <div class="stat-item armor">
          <span class="stat-value">{{ list.filter(e => e.type === 'armor').length }}</span>
          <span class="stat-label">防具类别</span>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-header">
        <span class="title">
          <el-icon><Medal /></el-icon>
          类别列表
        </span>
        <el-button type="primary" @click="handleAdd">
          <el-icon><Plus /></el-icon> 新增类别
        </el-button>
      </div>
      
      <div class="filter-bar">
        <div class="filter-group">
          <span class="filter-label">装备类型</span>
          <el-radio-group v-model="filterType" @change="fetchData" class="type-filter">
            <el-radio-button value="">
              <el-icon><Grid /></el-icon> 全部
            </el-radio-button>
            <el-radio-button value="weapon">
              <el-icon><Aim /></el-icon> 武器
            </el-radio-button>
            <el-radio-button value="armor">
              <el-icon><SetUp /></el-icon> 防具
            </el-radio-button>
          </el-radio-group>
        </div>
      </div>

      <el-table :data="list" v-loading="loading" stripe class="equipment-table">
        <el-table-column label="类别" min-width="200">
          <template #default="{ row }">
            <div class="category-cell">
              <div class="category-icon" :class="row.type">
                <el-icon v-if="row.type === 'weapon'"><Aim /></el-icon>
                <el-icon v-else><SetUp /></el-icon>
              </div>
              <div class="category-info">
                <span class="category-name">{{ row.name }}</span>
                <el-tag size="small" :type="row.type === 'weapon' ? 'danger' : 'success'">
                  {{ row.type === 'weapon' ? '武器' : '防具' }}
                </el-tag>
              </div>
            </div>
          </template>
        </el-table-column>
        <el-table-column prop="slot" label="装备槽位" width="150">
          <template #default="{ row }">
            <div class="slot-badge" v-if="row.slot">
              <el-icon><Position /></el-icon>
              <span>{{ slotNameMap[row.slot] || row.slot }}</span>
            </div>
            <span v-else class="text-muted">未设置</span>
          </template>
        </el-table-column>
        <el-table-column prop="description" label="描述" min-width="200">
          <template #default="{ row }">
            <span v-if="row.description">{{ row.description }}</span>
            <span v-else class="text-muted">暂无描述</span>
          </template>
        </el-table-column>
        <el-table-column prop="sort_order" label="排序" width="100">
          <template #default="{ row }">
            <span class="sort-badge">{{ row.sort_order }}</span>
          </template>
        </el-table-column>
        <el-table-column label="操作" fixed="right" width="120">
          <template #default="{ row }">
            <el-button type="primary" link @click="handleEdit(row)">编辑</el-button>
            <el-popconfirm title="确定删除该类别？" @confirm="handleDelete(row.id)">
              <template #reference>
                <el-button type="danger" link>删除</el-button>
              </template>
            </el-popconfirm>
          </template>
        </el-table-column>
      </el-table>
    </div>
  </div>

  <el-dialog v-model="dialogVisible" :title="form.id ? '编辑类别' : '新增类别'" width="520px" class="modern-dialog">
    <el-form ref="formRef" :model="form" :rules="rules" label-width="100px" class="modern-form">
      <div class="form-section">
        <div class="section-title">基本信息</div>
        <el-form-item label="类别名称" prop="name">
          <el-input v-model="form.name" placeholder="如: 剑, 刀, 头盔">
            <template #prefix>
              <el-icon><Medal /></el-icon>
            </template>
          </el-input>
        </el-form-item>
        <el-form-item label="装备类型" prop="type">
          <el-radio-group v-model="form.type" class="type-radio">
            <el-radio-button value="weapon">
              <el-icon><Aim /></el-icon> 武器
            </el-radio-button>
            <el-radio-button value="armor">
              <el-icon><SetUp /></el-icon> 防具
            </el-radio-button>
          </el-radio-group>
        </el-form-item>
        <el-form-item label="装备槽位" prop="slot">
          <el-select v-model="form.slot" placeholder="选择槽位" style="width: 100%">
            <el-option-group label="武器槽位">
              <el-option label="主手" value="main_hand" />
              <el-option label="副手" value="off_hand" />
              <el-option label="双手" value="both_hand" />
            </el-option-group>
            <el-option-group label="防具槽位">
              <el-option label="头部" value="head" />
              <el-option label="身体" value="body" />
              <el-option label="腿部" value="legs" />
              <el-option label="脚部" value="feet" />
            </el-option-group>
            <el-option-group label="其他">
              <el-option label="饰品" value="accessory" />
            </el-option-group>
          </el-select>
        </el-form-item>
        <el-form-item label="描述">
          <el-input v-model="form.description" type="textarea" :rows="2" placeholder="类别的说明和特点" />
        </el-form-item>
        <el-form-item label="排序权重">
          <el-input-number v-model="form.sort_order" :min="0" style="width: 100%" />
          <div class="form-tip">数值越小排序越靠前</div>
        </el-form-item>
      </div>
    </el-form>
    <template #footer>
      <el-button @click="dialogVisible = false">取消</el-button>
      <el-button type="primary" @click="submitForm" :loading="saving">
        <el-icon><Check /></el-icon> 保存类别
      </el-button>
    </template>
  </el-dialog>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { equipmentCategoryApi } from '@/api'
import { ElMessage } from 'element-plus'
import { Medal, Plus, Edit, Delete, Grid, Aim, SetUp, Position, Check } from '@element-plus/icons-vue'

const loading = ref(false)
const saving = ref(false)
const list = ref([])
const filterType = ref('')
const dialogVisible = ref(false)
const formRef = ref()

const slotNameMap = {
  main_hand: '主手',
  off_hand: '副手',
  both_hand: '双手',
  head: '头部',
  body: '身体',
  legs: '腿部',
  feet: '脚部',
  accessory: '饰品'
}

const defaultForm = { id: 0, name: '', type: 'weapon', slot: '', description: '', sort_order: 0 }
const form = reactive({ ...defaultForm })
const rules = {
  name: [{ required: true, message: '请输入类别名称', trigger: 'blur' }],
  type: [{ required: true, message: '请选择类型', trigger: 'change' }]
}

const fetchData = async () => {
  loading.value = true
  try {
    const res = await equipmentCategoryApi.list({ type: filterType.value || undefined })
    list.value = res.data
  } finally {
    loading.value = false
  }
}

const handleAdd = () => {
  Object.assign(form, defaultForm)
  dialogVisible.value = true
}

const handleEdit = (row) => {
  Object.assign(form, row)
  dialogVisible.value = true
}

const submitForm = async () => {
  await formRef.value.validate()
  saving.value = true
  try {
    if (form.id) {
      await equipmentCategoryApi.update(form.id, form)
    } else {
      await equipmentCategoryApi.create(form)
    }
    ElMessage.success('保存成功')
    dialogVisible.value = false
    fetchData()
  } finally {
    saving.value = false
  }
}

const handleDelete = async (id) => {
  await equipmentCategoryApi.delete(id)
  ElMessage.success('删除成功')
  fetchData()
}

onMounted(fetchData)
</script>

<style scoped lang="scss">
.equipment-page {
  .page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 24px;
    background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);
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
      gap: 24px;

      .stat-item {
        text-align: center;
        padding: 12px 20px;
        background: rgba(255, 255, 255, 0.15);
        border-radius: 12px;

        .stat-value {
          display: block;
          font-size: 28px;
          font-weight: 700;
        }
        .stat-label {
          font-size: 13px;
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

  .category-cell {
    display: flex;
    align-items: center;
    gap: 12px;

    .category-icon {
      width: 44px;
      height: 44px;
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 20px;

      &.weapon {
        background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
        color: white;
      }
      &.armor {
        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        color: white;
      }
    }

    .category-info {
      display: flex;
      flex-direction: column;
      gap: 4px;

      .category-name {
        font-weight: 500;
        color: var(--text-primary);
      }
    }
  }

  .slot-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 10px;
    background: var(--bg-secondary);
    border-radius: 6px;
    font-size: 13px;
    color: var(--text-secondary);
  }

  .sort-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 32px;
    height: 24px;
    padding: 0 8px;
    background: var(--bg-secondary);
    border-radius: 6px;
    font-size: 13px;
    font-weight: 500;
    color: var(--text-secondary);
  }

  .text-muted {
    color: var(--text-muted);
    font-size: 13px;
  }
}

.modern-dialog {
  .form-section {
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
