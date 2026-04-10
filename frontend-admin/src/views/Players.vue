<template>
  <div class="page-container">
    <div class="card">
      <div class="card-header">
        <div>
          <div class="title">
            <span class="icon primary"><el-icon><User /></el-icon></span>
            玩家管理
          </div>
          <div class="subtitle">管理游戏中的所有玩家账户</div>
        </div>
      </div>

      <div class="search-bar">
        <el-input v-model="keyword" placeholder="搜索用户名/昵称" clearable style="width: 280px" @keyup.enter="fetchData">
          <template #prefix><el-icon><Search /></el-icon></template>
        </el-input>
        <el-button type="primary" @click="fetchData">
          <el-icon><Search /></el-icon> 搜索
        </el-button>
      </div>

      <el-table :data="list" v-loading="loading" stripe style="width: 100%">
        <el-table-column prop="id" label="ID" width="70" align="center" />
        <el-table-column prop="username" label="用户名" min-width="180">
          <template #default="{ row }">
            <div class="user-cell">
              <div class="avatar">{{ (row.nickname || row.username || 'U').charAt(0).toUpperCase() }}</div>
              <div class="user-info">
                <div class="name">{{ row.username }}</div>
                <div class="nickname">{{ row.nickname || '—' }}</div>
              </div>
            </div>
          </template>
        </el-table-column>
        <el-table-column prop="level" label="等级" width="100" align="center">
          <template #default="{ row }">
            <div class="level-badge">
              <span class="level">Lv.{{ row.level }}</span>
            </div>
          </template>
        </el-table-column>
        <el-table-column prop="exp" label="经验值" min-width="120" align="right">
          <template #default="{ row }">
            <span class="exp-value">{{ formatNumber(row.exp) }}</span>
          </template>
        </el-table-column>
        <el-table-column prop="status" label="状态" width="90" align="center">
          <template #default="{ row }">
            <el-tag :type="row.status === 1 ? 'success' : 'danger'" size="small">
              {{ row.status === 1 ? '正常' : '禁用' }}
            </el-tag>
          </template>
        </el-table-column>
        <el-table-column prop="created_at" label="注册时间" min-width="160" />
        <el-table-column label="操作" fixed="right" width="180" align="center">
          <template #default="{ row }">
            <el-button type="primary" link @click="handleEdit(row)">编辑</el-button>
            <el-button type="success" link @click="handleGift(row)">赠送</el-button>
            <el-popconfirm title="确定删除该玩家？" @confirm="handleDelete(row.id)">
              <template #reference>
                <el-button type="danger" link>删除</el-button>
              </template>
            </el-popconfirm>
          </template>
        </el-table-column>
      </el-table>

      <el-pagination v-model:current-page="page" v-model:page-size="pageSize" :total="total" :page-sizes="[10, 20, 50]" layout="total, sizes, prev, pager, next" style="margin-top: 20px; justify-content: flex-end" @change="fetchData" />
    </div>

    <!-- 编辑弹窗 -->
    <el-dialog v-model="editVisible" title="编辑玩家" width="500px">
      <el-form :model="editForm" label-width="80px" label-position="top">
        <el-form-item label="昵称">
          <el-input v-model="editForm.nickname" placeholder="玩家昵称" />
        </el-form-item>
        <el-row :gutter="16">
          <el-col :span="12">
            <el-form-item label="等级">
              <el-input-number v-model="editForm.level" :min="1" style="width: 100%" />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="经验值">
              <el-input-number v-model="editForm.exp" :min="0" style="width: 100%" />
            </el-form-item>
          </el-col>
        </el-row>
        <el-form-item label="修改密码">
          <el-input v-model="editForm.password" type="password" placeholder="留空则不修改密码" show-password />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="editVisible = false">取消</el-button>
        <el-button type="primary" @click="submitEdit" :loading="saving">保存</el-button>
      </template>
    </el-dialog>

    <!-- 赠送弹窗 -->
    <el-dialog v-model="giftVisible" title="赠送物品" width="400px">
      <div class="gift-header">
        <div class="avatar large">{{ (giftTarget?.nickname || giftTarget?.username || 'U').charAt(0).toUpperCase() }}</div>
        <div class="info">
          <div class="name">{{ giftTarget?.nickname || giftTarget?.username }}</div>
          <div class="level">Lv.{{ giftTarget?.level }}</div>
        </div>
      </div>
      <el-form :model="giftForm" label-width="80px" label-position="top">
        <el-form-item label="选择物品">
          <el-select v-model="giftForm.item_id" placeholder="选择要赠送的物品" filterable style="width: 100%">
            <el-option
              v-for="item in itemList"
              :key="item.id"
              :label="item.name"
              :value="item.id"
            >
              <div class="item-option">
                <span>{{ item.name }}</span>
                <el-tag size="small" type="info">ID: {{ item.id }}</el-tag>
              </div>
            </el-option>
          </el-select>
        </el-form-item>
        <el-form-item label="数量">
          <el-input-number v-model="giftForm.quantity" :min="1" style="width: 100%" />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="giftVisible = false">取消</el-button>
        <el-button type="primary" @click="submitGift" :loading="saving" :disabled="!giftForm.item_id">
          <el-icon><Present /></el-icon> 赠送
        </el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { playerApi, itemApi } from '@/api'
import { ElMessage } from 'element-plus'
import { User, Search, Edit, Delete, Present } from '@element-plus/icons-vue'

const loading = ref(false)
const saving = ref(false)
const list = ref([])
const itemList = ref([])
const keyword = ref('')
const page = ref(1)
const pageSize = ref(20)
const total = ref(0)

const editVisible = ref(false)
const editForm = reactive({ id: 0, nickname: '', level: 1, exp: 0, password: '' })

const giftVisible = ref(false)
const giftTarget = ref(null)
const giftForm = reactive({ playerId: 0, item_id: null, quantity: 1 })

const formatNumber = (num) => {
  return num?.toLocaleString() || '0'
}

const fetchItems = async () => {
  try {
    const res = await itemApi.list()
    itemList.value = res.data || []
  } catch (e) {
    console.error('加载物品列表失败', e)
  }
}

const fetchData = async () => {
  loading.value = true
  try {
    const res = await playerApi.list({ page: page.value, page_size: pageSize.value, keyword: keyword.value })
    list.value = res.data
    total.value = res.total
  } finally {
    loading.value = false
  }
}

const handleEdit = (row) => {
  Object.assign(editForm, { ...row, password: '' })
  editVisible.value = true
}

const submitEdit = async () => {
  saving.value = true
  try {
    const data = { ...editForm }
    // 如果密码为空，不发送密码字段
    if (!data.password) {
      delete data.password
    }
    await playerApi.update(editForm.id, data)
    ElMessage.success('保存成功')
    editVisible.value = false
    fetchData()
  } finally {
    saving.value = false
  }
}

const handleGift = (row) => {
  giftTarget.value = row
  giftForm.playerId = row.id
  giftForm.item_id = null
  giftForm.quantity = 1
  giftVisible.value = true
}

const submitGift = async () => {
  saving.value = true
  try {
    await playerApi.gift(giftForm.playerId, { item_id: giftForm.item_id, quantity: giftForm.quantity })
    ElMessage.success('赠送成功')
    giftVisible.value = false
  } finally {
    saving.value = false
  }
}

const handleDelete = async (id) => {
  await playerApi.delete(id)
  ElMessage.success('删除成功')
  fetchData()
}

onMounted(() => {
  fetchData()
  fetchItems()
})
</script>

<style lang="scss" scoped>
.subtitle { font-size: 13px; color: var(--text-secondary); margin-top: 4px; }

.user-cell {
  display: flex;
  align-items: center;
  gap: 12px;

  .avatar {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-light) 100%);
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
    font-weight: 600;
  }

  .user-info {
    .name { font-weight: 600; color: var(--text-primary); font-size: 13px; }
    .nickname { font-size: 12px; color: var(--text-secondary); }
  }
}

.level-badge {
  display: inline-flex;
  align-items: center;
  padding: 4px 12px;
  background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
  border-radius: 20px;

  .level {
    font-weight: 700;
    color: #92400e;
    font-size: 12px;
  }
}

.exp-value {
  font-family: 'JetBrains Mono', monospace;
  font-weight: 600;
  color: var(--text-primary);
}

.gift-header {
  display: flex;
  align-items: center;
  gap: 16px;
  padding: 20px;
  background: var(--bg-secondary);
  border-radius: var(--radius-lg);
  margin-bottom: 24px;

  .avatar.large {
    width: 56px;
    height: 56px;
    border-radius: 14px;
    background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-light) 100%);
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 22px;
    font-weight: 600;
  }

  .info {
    .name { font-size: 16px; font-weight: 600; color: var(--text-primary); }
    .level { font-size: 13px; color: var(--text-secondary); margin-top: 2px; }
  }
}

.item-option {
  display: flex;
  justify-content: space-between;
  align-items: center;
  width: 100%;
}
</style>
