<template>
  <div class="page-container">
    <!-- 默认值设置 -->
    <div class="card">
      <div class="card-header">
        <div>
          <div class="title">
            <span class="icon warning"><el-icon><Setting /></el-icon></span>
            技能默认值
          </div>
          <div class="subtitle">设置技能的全局默认参数</div>
        </div>
        <div class="actions">
          <el-button type="primary" @click="saveDefaults" :loading="savingDefaults">保存默认值</el-button>
        </div>
      </div>
      <el-form :model="defaults" label-position="top" v-loading="loadingDefaults">
        <el-row :gutter="24">
          <el-col :span="6">
            <el-form-item label="伤害目标属性">
              <el-input v-model="defaults.damage_target" placeholder="如: hp" />
            </el-form-item>
          </el-col>
          <el-col :span="6">
            <el-form-item label="消耗目标属性">
              <el-input v-model="defaults.cost_target" placeholder="如: mp" />
            </el-form-item>
          </el-col>
          <el-col :span="6">
            <el-form-item label="伤害值公式">
              <el-input v-model="defaults.damage_formula" placeholder="如: attack * 1.5" />
            </el-form-item>
          </el-col>
          <el-col :span="6">
            <el-form-item label="消耗值公式">
              <el-input v-model="defaults.cost_formula" placeholder="如: 10" />
            </el-form-item>
          </el-col>
        </el-row>
      </el-form>
    </div>

    <!-- 技能列表 -->
    <div class="card">
      <div class="card-header">
        <div>
          <div class="title">
            <span class="icon primary"><el-icon><MagicStick /></el-icon></span>
            技能列表
          </div>
          <div class="subtitle">管理游戏中的所有技能</div>
        </div>
        <div class="actions">
          <el-button type="primary" @click="handleAdd">
            <el-icon><Plus /></el-icon> 新增技能
          </el-button>
        </div>
      </div>

      <el-table :data="list" v-loading="loading" stripe>
        <el-table-column prop="sort_order" label="排序" width="70" align="center">
          <template #default="{ row }">
            <span class="sort-badge">{{ row.sort_order }}</span>
          </template>
        </el-table-column>
        <el-table-column prop="name" label="技能" width="180">
          <template #default="{ row }">
            <div class="skill-cell">
              <div class="skill-icon" :class="row.type">
                <el-icon><MagicStick /></el-icon>
              </div>
              <div class="skill-info">
                <div class="name">{{ row.name }}</div>
                <code class="code">{{ row.code }}</code>
              </div>
            </div>
          </template>
        </el-table-column>
        <el-table-column prop="type" label="类型" width="100" align="center">
          <template #default="{ row }">
            <el-tag :type="row.type === 'active' ? 'primary' : 'info'" size="small">
              {{ row.type === 'active' ? '主动' : '被动' }}
            </el-tag>
          </template>
        </el-table-column>
        <el-table-column prop="damage_formula" label="伤害公式" min-width="180">
          <template #default="{ row }">
            <code v-if="row.damage_formula" class="formula">{{ row.damage_formula }}</code>
            <span v-else class="text-secondary">使用默认</span>
          </template>
        </el-table-column>
        <el-table-column prop="cost_formula" label="消耗公式" width="120">
          <template #default="{ row }">
            <code v-if="row.cost_formula" class="formula">{{ row.cost_formula }}</code>
            <span v-else class="text-secondary">使用默认</span>
          </template>
        </el-table-column>
        <el-table-column prop="cooldown" label="冷却" width="80" align="center">
          <template #default="{ row }">
            <span v-if="row.cooldown">{{ row.cooldown }}s</span>
            <span v-else class="text-secondary">—</span>
          </template>
        </el-table-column>
        <el-table-column label="操作" fixed="right" width="140" align="center">
          <template #default="{ row }">
            <el-button type="primary" link @click="handleEdit(row)">编辑</el-button>
            <el-popconfirm title="确定删除该技能？" @confirm="handleDelete(row.id)">
              <template #reference>
                <el-button type="danger" link>删除</el-button>
              </template>
            </el-popconfirm>
          </template>
        </el-table-column>
      </el-table>
    </div>

    <!-- 编辑弹窗 -->
    <el-dialog v-model="dialogVisible" :title="form.id ? '编辑技能' : '新增技能'" width="600px">
      <el-form ref="formRef" :model="form" :rules="rules" label-position="top">
        <el-row :gutter="16">
          <el-col :span="12">
            <el-form-item label="技能名称" prop="name">
              <el-input v-model="form.name" placeholder="如: 火球术" />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="技能代码" prop="code">
              <el-input v-model="form.code" placeholder="如: fireball" :disabled="!!form.id" />
            </el-form-item>
          </el-col>
        </el-row>
        <el-form-item label="技能类型" prop="type">
          <el-radio-group v-model="form.type">
            <el-radio-button value="active">
              <el-icon><Lightning /></el-icon> 主动技能
            </el-radio-button>
            <el-radio-button value="passive">
              <el-icon><Star /></el-icon> 被动技能
            </el-radio-button>
          </el-radio-group>
        </el-form-item>
        <el-form-item label="技能描述">
          <el-input v-model="form.description" type="textarea" :rows="2" placeholder="技能效果说明" />
        </el-form-item>
        <el-row :gutter="16">
          <el-col :span="12">
            <el-form-item label="伤害目标属性">
              <el-input v-model="form.damage_target" placeholder="留空使用默认值" />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="消耗目标属性">
              <el-input v-model="form.cost_target" placeholder="留空使用默认值" />
            </el-form-item>
          </el-col>
        </el-row>
        <el-row :gutter="16">
          <el-col :span="12">
            <el-form-item label="伤害公式">
              <el-input v-model="form.damage_formula" placeholder="留空使用默认值" />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="消耗公式">
              <el-input v-model="form.cost_formula" placeholder="留空使用默认值" />
            </el-form-item>
          </el-col>
        </el-row>
        <el-row :gutter="16">
          <el-col :span="12">
            <el-form-item label="冷却时间(秒)">
              <el-input-number v-model="form.cooldown" :min="0" style="width: 100%" />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="排序">
              <el-input-number v-model="form.sort_order" :min="0" style="width: 100%" />
            </el-form-item>
          </el-col>
        </el-row>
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
import { skillApi } from '@/api'
import { ElMessage } from 'element-plus'
import { Setting, MagicStick, Plus, Edit, Delete, Lightning, Star } from '@element-plus/icons-vue'

const loading = ref(false)
const saving = ref(false)
const loadingDefaults = ref(false)
const savingDefaults = ref(false)
const list = ref([])
const dialogVisible = ref(false)
const formRef = ref()

const defaults = reactive({ damage_target: 'hp', cost_target: 'mp', damage_formula: '', cost_formula: '' })
const defaultForm = { id: 0, name: '', code: '', type: 'active', description: '', damage_target: '', cost_target: '', damage_formula: '', cost_formula: '', cooldown: 0, sort_order: 0 }
const form = reactive({ ...defaultForm })
const rules = {
  name: [{ required: true, message: '请输入技能名称', trigger: 'blur' }],
  code: [{ required: true, message: '请输入技能代码', trigger: 'blur' }]
}

const fetchDefaults = async () => {
  loadingDefaults.value = true
  try {
    const res = await skillApi.getDefaults()
    Object.assign(defaults, res.data)
  } finally { loadingDefaults.value = false }
}

const saveDefaults = async () => {
  savingDefaults.value = true
  try {
    await skillApi.updateDefaults(defaults)
    ElMessage.success('保存成功')
  } finally { savingDefaults.value = false }
}

const fetchData = async () => {
  loading.value = true
  try {
    const res = await skillApi.list()
    list.value = res.data
  } finally { loading.value = false }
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
      await skillApi.update(form.id, form)
    } else {
      await skillApi.create(form)
    }
    ElMessage.success('保存成功')
    dialogVisible.value = false
    fetchData()
  } finally { saving.value = false }
}

const handleDelete = async (id) => {
  await skillApi.delete(id)
  ElMessage.success('删除成功')
  fetchData()
}

onMounted(() => { fetchDefaults(); fetchData() })
</script>

<style lang="scss" scoped>
.subtitle { font-size: 13px; color: var(--text-secondary); margin-top: 4px; }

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

.skill-cell {
  display: flex;
  align-items: center;
  gap: 12px;

  .skill-icon {
    width: 40px;
    height: 40px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;

    &.active {
      background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
      color: #92400e;
    }

    &.passive {
      background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);
      color: #1e40af;
    }
  }

  .skill-info {
    .name { font-weight: 600; color: var(--text-primary); }
    .code {
      font-size: 11px;
      background: var(--bg-secondary);
      padding: 2px 6px;
      border-radius: 4px;
      color: var(--text-secondary);
    }
  }
}

.formula {
  background: var(--bg-secondary);
  padding: 4px 8px;
  border-radius: 6px;
  font-family: 'JetBrains Mono', monospace;
  font-size: 12px;
  color: var(--text-regular);
}

:deep(.el-radio-button__inner) {
  display: flex;
  align-items: center;
  gap: 6px;
}
</style>
