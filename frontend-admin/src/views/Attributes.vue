<template>
  <div class="page-container">
    <div class="card">
      <div class="card-header">
        <div>
          <div class="title">
            <span class="icon primary"><el-icon><DataLine /></el-icon></span>
            属性定义
          </div>
          <div class="subtitle">定义游戏中角色的各种属性，如生命值、攻击力等</div>
        </div>
        <div class="actions">
          <el-button type="primary" @click="handleAdd">
            <el-icon><Plus /></el-icon> 新增属性
          </el-button>
        </div>
      </div>

      <el-table :data="list" v-loading="loading" stripe>
        <el-table-column prop="sort_order" label="排序" width="70" align="center">
          <template #default="{ row }">
            <span class="sort-badge">{{ row.sort_order }}</span>
          </template>
        </el-table-column>
        <el-table-column prop="code" label="属性代码" width="140">
          <template #default="{ row }">
            <code class="code-tag">{{ row.code }}</code>
          </template>
        </el-table-column>
        <el-table-column prop="name" label="属性名称" width="140">
          <template #default="{ row }">
            <span class="attr-name">{{ row.name }}</span>
          </template>
        </el-table-column>
        <el-table-column prop="default_value" label="默认值" width="100" align="center">
          <template #default="{ row }">
            <el-tag type="info" size="small">{{ row.default_value }}</el-tag>
          </template>
        </el-table-column>
        <el-table-column prop="formula" label="计算公式" min-width="200">
          <template #default="{ row }">
            <code v-if="row.formula" class="formula-code">{{ row.formula }}</code>
            <span v-else class="text-secondary">—</span>
          </template>
        </el-table-column>
        <el-table-column prop="description" label="描述" min-width="150">
          <template #default="{ row }">
            <span class="text-secondary">{{ row.description || '—' }}</span>
          </template>
        </el-table-column>
        <el-table-column label="操作" fixed="right" width="140" align="center">
          <template #default="{ row }">
            <el-button type="primary" link @click="handleEdit(row)">编辑</el-button>
            <el-popconfirm title="确定删除该属性？" @confirm="handleDelete(row.id)">
              <template #reference>
                <el-button type="danger" link>删除</el-button>
              </template>
            </el-popconfirm>
          </template>
        </el-table-column>
      </el-table>
    </div>

    <!-- 编辑弹窗 -->
    <el-dialog v-model="dialogVisible" :title="form.id ? '编辑属性' : '新增属性'" width="520px" destroy-on-close>
      <el-form ref="formRef" :model="form" :rules="rules" label-width="100px" label-position="top">
        <el-row :gutter="16">
          <el-col :span="12">
            <el-form-item label="属性代码" prop="code">
              <el-input v-model="form.code" placeholder="如: hp, attack" :disabled="!!form.id" />
              <div class="form-tip">唯一标识，创建后不可修改</div>
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="属性名称" prop="name">
              <el-input v-model="form.name" placeholder="如: 生命值" />
            </el-form-item>
          </el-col>
        </el-row>
        <el-row :gutter="16">
          <el-col :span="12">
            <el-form-item label="默认值" prop="default_value">
              <el-input v-model="form.default_value" placeholder="如: 100" />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="排序">
              <el-input-number v-model="form.sort_order" :min="0" style="width: 100%" />
            </el-form-item>
          </el-col>
        </el-row>
        <el-form-item label="计算公式" prop="formula">
          <el-input v-model="form.formula" placeholder="如: base + level * 10" />
          <div class="form-tip">可用变量: base(基础值), level(等级)</div>
        </el-form-item>
        <el-form-item label="描述">
          <el-input v-model="form.description" type="textarea" :rows="2" placeholder="属性说明" />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="dialogVisible = false">取消</el-button>
        <el-button type="primary" @click="submitForm" :loading="saving">保存</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { attributeApi } from '@/api'
import { ElMessage } from 'element-plus'
import { DataLine, Plus, Edit, Delete } from '@element-plus/icons-vue'

const loading = ref(false)
const saving = ref(false)
const list = ref([])
const dialogVisible = ref(false)
const formRef = ref()

const defaultForm = { id: 0, code: '', name: '', default_value: '0', formula: '', description: '', sort_order: 0 }
const form = reactive({ ...defaultForm })
const rules = {
  code: [{ required: true, message: '请输入属性代码', trigger: 'blur' }],
  name: [{ required: true, message: '请输入属性名称', trigger: 'blur' }]
}

const fetchData = async () => {
  loading.value = true
  try {
    const res = await attributeApi.list()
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
      await attributeApi.update(form.id, form)
    } else {
      await attributeApi.create(form)
    }
    ElMessage.success('保存成功')
    dialogVisible.value = false
    fetchData()
  } finally {
    saving.value = false
  }
}

const handleDelete = async (id) => {
  await attributeApi.delete(id)
  ElMessage.success('删除成功')
  fetchData()
}

onMounted(fetchData)
</script>

<style lang="scss" scoped>
.sort-badge {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 28px;
  height: 28px;
  background: var(--bg-secondary);
  border-radius: 6px;
  font-size: 12px;
  font-weight: 600;
  color: var(--text-secondary);
}

.code-tag {
  background: var(--primary-bg);
  color: var(--primary-color);
  padding: 4px 10px;
  border-radius: 6px;
  font-family: 'JetBrains Mono', monospace;
  font-size: 12px;
  font-weight: 500;
}

.attr-name {
  font-weight: 600;
  color: var(--text-primary);
}

.formula-code {
  background: var(--bg-secondary);
  color: var(--text-regular);
  padding: 4px 10px;
  border-radius: 6px;
  font-family: 'JetBrains Mono', monospace;
  font-size: 12px;
}

.form-tip {
  font-size: 12px;
  color: var(--text-secondary);
  margin-top: 4px;
}

.subtitle {
  font-size: 13px;
  color: var(--text-secondary);
  margin-top: 4px;
}
</style>
