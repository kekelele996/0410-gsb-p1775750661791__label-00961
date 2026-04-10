<template>
  <div class="items-page">
    <!-- 页面头部 -->
    <div class="page-header">
      <div class="header-content">
        <div class="header-icon">
          <el-icon><Box /></el-icon>
        </div>
        <div class="header-text">
          <h2>物品道具</h2>
          <p>管理游戏中的所有物品、装备和消耗品</p>
        </div>
      </div>
      <div class="header-stats">
        <div class="stat-item">
          <span class="stat-value">{{ categories.length }}</span>
          <span class="stat-label">分类数</span>
        </div>
        <div class="stat-item">
          <span class="stat-value">{{ items.length }}</span>
          <span class="stat-label">物品数</span>
        </div>
      </div>
    </div>

    <div class="items-layout">
      <!-- 左侧分类面板 -->
      <div class="category-panel card">
        <div class="panel-header">
          <span class="panel-title">
            <el-icon><Folder /></el-icon>
            物品分类
          </span>
          <el-button type="primary" size="small" circle @click="handleAddCategory">
            <el-icon><Plus /></el-icon>
          </el-button>
        </div>
        
        <div class="category-list">
          <div 
            class="category-item" 
            :class="{ active: currentCategoryId === 0 }"
            @click="handleCategorySelect('0')"
          >
            <div class="category-icon all">
              <el-icon><Grid /></el-icon>
            </div>
            <div class="category-info">
              <span class="category-name">全部物品</span>
              <span class="category-count">{{ items.length }} 个</span>
            </div>
          </div>
          
          <div 
            v-for="cat in categories" 
            :key="cat.id"
            class="category-item"
            :class="{ active: currentCategoryId === cat.id }"
            @click="handleCategorySelect(String(cat.id))"
          >
            <div class="category-icon" :class="cat.type">
              <el-icon>
                <component :is="typeIconMap[cat.type]" />
              </el-icon>
            </div>
            <div class="category-info">
              <span class="category-name">{{ cat.name }}</span>
              <el-tag size="small" :type="typeTagMap[cat.type]">{{ typeNameMap[cat.type] }}</el-tag>
            </div>
            <el-dropdown trigger="click" @command="(cmd) => handleCategoryAction(cmd, cat)">
              <el-button type="info" link class="category-more">
                <el-icon><MoreFilled /></el-icon>
              </el-button>
              <template #dropdown>
                <el-dropdown-menu>
                  <el-dropdown-item command="edit">
                    <el-icon><Edit /></el-icon> 编辑
                  </el-dropdown-item>
                  <el-dropdown-item command="delete" divided>
                    <el-icon><Delete /></el-icon> 删除
                  </el-dropdown-item>
                </el-dropdown-menu>
              </template>
            </el-dropdown>
          </div>
        </div>
      </div>

      <!-- 右侧物品列表 -->
      <div class="items-panel card">
        <div class="card-header">
          <span class="title">
            <el-icon><Box /></el-icon>
            {{ currentCategoryId ? categories.find(c => c.id === currentCategoryId)?.name || '物品列表' : '全部物品' }}
          </span>
          <el-button type="primary" @click="handleAddItem">
            <el-icon><Plus /></el-icon> 新增物品
          </el-button>
        </div>
        
        <el-table :data="items" v-loading="loading" stripe class="items-table">
          <el-table-column label="物品" min-width="200">
            <template #default="{ row }">
              <div class="item-cell">
                <div class="item-icon" :class="getCategoryType(row.category_id)">
                  <el-icon><Box /></el-icon>
                </div>
                <div class="item-info">
                  <span class="item-name">{{ row.name }}</span>
                  <code class="item-code">{{ row.code }}</code>
                </div>
              </div>
            </template>
          </el-table-column>
          <el-table-column prop="category_name" label="分类" width="120">
            <template #default="{ row }">
              <el-tag size="small" type="info">{{ row.category_name || '-' }}</el-tag>
            </template>
          </el-table-column>
          <el-table-column label="效果公式" min-width="180">
            <template #default="{ row }">
              <code v-if="row.effect_formula" class="formula-code">{{ row.effect_formula }}</code>
              <span v-else class="text-muted">无效果</span>
            </template>
          </el-table-column>
          <el-table-column label="价格" width="150">
            <template #default="{ row }">
              <div class="price-cell">
                <span class="price buy">
                  <el-icon><Sell /></el-icon>
                  {{ row.price_buy || 0 }}
                </span>
                <span class="price sell">
                  <el-icon><ShoppingCart /></el-icon>
                  {{ row.price_sell || 0 }}
                </span>
              </div>
            </template>
          </el-table-column>
          <el-table-column label="属性" width="100">
            <template #default="{ row }">
              <el-tag v-if="row.stackable" size="small" type="success">可堆叠</el-tag>
              <el-tag v-else size="small" type="info">不可堆叠</el-tag>
            </template>
          </el-table-column>
          <el-table-column label="操作" fixed="right" width="120">
            <template #default="{ row }">
              <el-button type="primary" link @click="handleEditItem(row)">编辑</el-button>
              <el-popconfirm title="确定删除该物品？" @confirm="handleDeleteItem(row.id)">
                <template #reference>
                  <el-button type="danger" link>删除</el-button>
                </template>
              </el-popconfirm>
            </template>
          </el-table-column>
        </el-table>
      </div>
    </div>
  </div>

  <!-- 分类弹窗 -->
  <el-dialog v-model="categoryDialogVisible" :title="categoryForm.id ? '编辑分类' : '新增分类'" width="480px" class="modern-dialog">
    <el-form :model="categoryForm" label-width="90px" class="modern-form">
      <el-form-item label="分类名称">
        <el-input v-model="categoryForm.name" placeholder="如: 药品, 武器">
          <template #prefix>
            <el-icon><Folder /></el-icon>
          </template>
        </el-input>
      </el-form-item>
      <el-form-item label="分类类型">
        <el-radio-group v-model="categoryForm.type" class="type-radio-group">
          <el-radio-button value="consumable">
            <el-icon><Coffee /></el-icon> 消耗品
          </el-radio-button>
          <el-radio-button value="equipment">
            <el-icon><Medal /></el-icon> 装备
          </el-radio-button>
          <el-radio-button value="material">
            <el-icon><Coin /></el-icon> 材料
          </el-radio-button>
          <el-radio-button value="quest">
            <el-icon><Document /></el-icon> 任务
          </el-radio-button>
        </el-radio-group>
      </el-form-item>
      <el-form-item label="排序权重">
        <el-input-number v-model="categoryForm.sort_order" :min="0" style="width: 100%" />
        <div class="form-tip">数值越小排序越靠前</div>
      </el-form-item>
    </el-form>
    <template #footer>
      <el-button @click="categoryDialogVisible = false">取消</el-button>
      <el-button type="primary" @click="submitCategory" :loading="saving">
        <el-icon><Check /></el-icon> 保存
      </el-button>
    </template>
  </el-dialog>

  <!-- 物品弹窗 -->
  <el-dialog v-model="itemDialogVisible" :title="itemForm.id ? '编辑物品' : '新增物品'" width="680px" class="modern-dialog">
    <el-form ref="itemFormRef" :model="itemForm" :rules="itemRules" label-width="100px" class="modern-form">
      <div class="form-section">
        <div class="section-title">基本信息</div>
        <el-row :gutter="16">
          <el-col :span="12">
            <el-form-item label="物品名称" prop="name">
              <el-input v-model="itemForm.name" placeholder="如: 小血瓶">
                <template #prefix>
                  <el-icon><Box /></el-icon>
                </template>
              </el-input>
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="物品代码" prop="code">
              <el-input v-model="itemForm.code" placeholder="如: small_hp_potion" :disabled="!!itemForm.id">
                <template #prefix>
                  <el-icon><Key /></el-icon>
                </template>
              </el-input>
            </el-form-item>
          </el-col>
        </el-row>
        <el-form-item label="所属分类" prop="category_id">
          <el-select v-model="itemForm.category_id" style="width: 100%" placeholder="选择物品分类">
            <el-option v-for="cat in categories" :key="cat.id" :label="cat.name" :value="cat.id">
              <div class="select-option">
                <el-tag size="small" :type="typeTagMap[cat.type]">{{ typeNameMap[cat.type] }}</el-tag>
                <span>{{ cat.name }}</span>
              </div>
            </el-option>
          </el-select>
        </el-form-item>
        <el-form-item label="物品描述">
          <el-input v-model="itemForm.description" type="textarea" :rows="2" placeholder="描述物品的用途和特点" />
        </el-form-item>
      </div>

      <div class="form-section">
        <div class="section-title">效果配置</div>
        <el-form-item label="效果公式">
          <el-input v-model="itemForm.effect_formula" placeholder="如: hp + 100 表示恢复100生命值">
            <template #append>
              <el-tooltip content="可用变量: hp, mp, attack 等属性代码" placement="top">
                <el-icon><QuestionFilled /></el-icon>
              </el-tooltip>
            </template>
          </el-input>
          <div class="form-tip">使用属性代码编写公式，如 hp + 100 表示恢复100生命值</div>
        </el-form-item>
        <el-form-item label="属性加成">
          <el-input v-model="attributesText" placeholder='JSON格式，如: {"attack": 10, "defense": 5}' />
        </el-form-item>
      </div>

      <div class="form-section">
        <div class="section-title">交易设置</div>
        <el-row :gutter="16">
          <el-col :span="12">
            <el-form-item label="购买价格">
              <el-input-number v-model="itemForm.price_buy" :min="0" style="width: 100%">
                <template #prefix>
                  <el-icon><Sell /></el-icon>
                </template>
              </el-input-number>
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="出售价格">
              <el-input-number v-model="itemForm.price_sell" :min="0" style="width: 100%">
                <template #prefix>
                  <el-icon><ShoppingCart /></el-icon>
                </template>
              </el-input-number>
            </el-form-item>
          </el-col>
        </el-row>
        <el-row :gutter="16">
          <el-col :span="12">
            <el-form-item label="可堆叠">
              <el-switch v-model="itemForm.stackable" :active-value="1" :inactive-value="0" active-text="是" inactive-text="否" />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="等级要求">
              <el-input-number v-model="itemForm.level_required" :min="1" style="width: 100%" />
            </el-form-item>
          </el-col>
        </el-row>
      </div>
    </el-form>
    <template #footer>
      <el-button @click="itemDialogVisible = false">取消</el-button>
      <el-button type="primary" @click="submitItem" :loading="saving">
        <el-icon><Check /></el-icon> 保存物品
      </el-button>
    </template>
  </el-dialog>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { itemApi, itemCategoryApi } from '@/api'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Box, Folder, Grid, Plus, Edit, Delete, MoreFilled, Sell, ShoppingCart, Coffee, Medal, Coin, Document, Check, Key, QuestionFilled } from '@element-plus/icons-vue'

const loading = ref(false)
const saving = ref(false)
const categories = ref([])
const items = ref([])
const currentCategoryId = ref(0)

const typeNameMap = { consumable: '消耗品', equipment: '装备', material: '材料', quest: '任务' }
const typeTagMap = { consumable: 'success', equipment: 'warning', material: 'info', quest: 'danger' }
const typeIconMap = { consumable: Coffee, equipment: Medal, material: Coin, quest: Document }

// 分类
const categoryDialogVisible = ref(false)
const categoryForm = reactive({ id: 0, name: '', type: 'consumable', sort_order: 0 })

// 物品
const itemDialogVisible = ref(false)
const itemFormRef = ref()
const defaultItemForm = { id: 0, name: '', code: '', category_id: null, description: '', effect_formula: '', attributes: {}, price_buy: 0, price_sell: 0, stackable: 1, level_required: 1, sort_order: 0 }
const itemForm = reactive({ ...defaultItemForm })
const itemRules = {
  name: [{ required: true, message: '请输入物品名称', trigger: 'blur' }],
  code: [{ required: true, message: '请输入物品代码', trigger: 'blur' }],
  category_id: [{ required: true, message: '请选择分类', trigger: 'change' }]
}

const attributesText = computed({
  get: () => itemForm.attributes ? JSON.stringify(itemForm.attributes) : '',
  set: val => { try { itemForm.attributes = JSON.parse(val) } catch {} }
})

const fetchCategories = async () => {
  const res = await itemCategoryApi.list()
  categories.value = res.data
}

const fetchItems = async () => {
  loading.value = true
  try {
    const res = await itemApi.list({ category_id: currentCategoryId.value || undefined })
    items.value = res.data
  } finally {
    loading.value = false
  }
}

const handleCategorySelect = (index) => {
  currentCategoryId.value = parseInt(index)
  fetchItems()
}

const handleAddCategory = () => {
  Object.assign(categoryForm, { id: 0, name: '', type: 'consumable', sort_order: 0 })
  categoryDialogVisible.value = true
}

const handleCategoryAction = async (cmd, cat) => {
  if (cmd === 'edit') {
    Object.assign(categoryForm, cat)
    categoryDialogVisible.value = true
  } else if (cmd === 'delete') {
    try {
      await ElMessageBox.confirm('确定删除该分类？删除后该分类下的物品将变为未分类状态', '删除确认', { type: 'warning' })
      await itemCategoryApi.delete(cat.id)
      ElMessage.success('删除成功')
      fetchCategories()
      if (currentCategoryId.value === cat.id) {
        currentCategoryId.value = 0
        fetchItems()
      }
    } catch {}
  }
}

const getCategoryType = (categoryId) => {
  const cat = categories.value.find(c => c.id === categoryId)
  return cat?.type || 'consumable'
}

const submitCategory = async () => {
  saving.value = true
  try {
    if (categoryForm.id) {
      await itemCategoryApi.update(categoryForm.id, categoryForm)
    } else {
      await itemCategoryApi.create(categoryForm)
    }
    ElMessage.success('保存成功')
    categoryDialogVisible.value = false
    fetchCategories()
  } finally {
    saving.value = false
  }
}

const handleAddItem = () => {
  Object.assign(itemForm, { ...defaultItemForm, category_id: currentCategoryId.value || null, attributes: {} })
  itemDialogVisible.value = true
}

const handleEditItem = (row) => {
  Object.assign(itemForm, { ...row, attributes: row.attributes || {} })
  itemDialogVisible.value = true
}

const submitItem = async () => {
  await itemFormRef.value.validate()
  saving.value = true
  try {
    if (itemForm.id) {
      await itemApi.update(itemForm.id, itemForm)
    } else {
      await itemApi.create(itemForm)
    }
    ElMessage.success('保存成功')
    itemDialogVisible.value = false
    fetchItems()
  } finally {
    saving.value = false
  }
}

const handleDeleteItem = async (id) => {
  await itemApi.delete(id)
  ElMessage.success('删除成功')
  fetchItems()
}

onMounted(() => {
  fetchCategories()
  fetchItems()
})
</script>

<style scoped lang="scss">
.items-page {
  .page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 24px;
    background: linear-gradient(135deg, var(--primary-color) 0%, #7c3aed 100%);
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

        .stat-value {
          display: block;
          font-size: 28px;
          font-weight: 700;
        }
        .stat-label {
          font-size: 13px;
          opacity: 0.85;
        }
      }
    }
  }

  .items-layout {
    display: flex;
    gap: 20px;
  }

  .category-panel {
    width: 280px;
    flex-shrink: 0;

    .panel-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 16px 20px;
      border-bottom: 1px solid var(--border-color);

      .panel-title {
        display: flex;
        align-items: center;
        gap: 8px;
        font-weight: 600;
        color: var(--text-primary);
      }
    }

    .category-list {
      padding: 12px;
    }

    .category-item {
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 12px;
      border-radius: 10px;
      cursor: pointer;
      transition: all 0.2s;
      margin-bottom: 4px;

      &:hover {
        background: var(--bg-secondary);
      }

      &.active {
        background: linear-gradient(135deg, rgba(99, 102, 241, 0.1) 0%, rgba(124, 58, 237, 0.1) 100%);
        
        .category-icon {
          transform: scale(1.05);
        }
      }

      .category-icon {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        transition: transform 0.2s;

        &.all {
          background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
          color: white;
        }
        &.consumable {
          background: linear-gradient(135deg, #10b981 0%, #059669 100%);
          color: white;
        }
        &.equipment {
          background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
          color: white;
        }
        &.material {
          background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
          color: white;
        }
        &.quest {
          background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
          color: white;
        }
      }

      .category-info {
        flex: 1;
        min-width: 0;

        .category-name {
          display: block;
          font-weight: 500;
          color: var(--text-primary);
          margin-bottom: 2px;
        }
        .category-count {
          font-size: 12px;
          color: var(--text-secondary);
        }
      }

      .category-more {
        opacity: 0;
        transition: opacity 0.2s;
      }

      &:hover .category-more {
        opacity: 1;
      }
    }
  }

  .items-panel {
    flex: 1;
    min-width: 0;

    .card-header {
      .title {
        display: flex;
        align-items: center;
        gap: 8px;
      }
    }
  }

  .item-cell {
    display: flex;
    align-items: center;
    gap: 12px;

    .item-icon {
      width: 40px;
      height: 40px;
      border-radius: 10px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 18px;

      &.consumable {
        background: rgba(16, 185, 129, 0.1);
        color: #10b981;
      }
      &.equipment {
        background: rgba(245, 158, 11, 0.1);
        color: #f59e0b;
      }
      &.material {
        background: rgba(59, 130, 246, 0.1);
        color: #3b82f6;
      }
      &.quest {
        background: rgba(239, 68, 68, 0.1);
        color: #ef4444;
      }
    }

    .item-info {
      .item-name {
        display: block;
        font-weight: 500;
        color: var(--text-primary);
      }
      .item-code {
        font-size: 12px;
        color: var(--text-secondary);
        background: var(--bg-secondary);
        padding: 2px 6px;
        border-radius: 4px;
        font-family: var(--font-mono);
      }
    }
  }

  .formula-code {
    background: linear-gradient(135deg, rgba(99, 102, 241, 0.1) 0%, rgba(124, 58, 237, 0.1) 100%);
    color: var(--primary-color);
    padding: 4px 10px;
    border-radius: 6px;
    font-family: var(--font-mono);
    font-size: 12px;
  }

  .price-cell {
    display: flex;
    flex-direction: column;
    gap: 4px;

    .price {
      display: flex;
      align-items: center;
      gap: 4px;
      font-size: 13px;

      &.buy {
        color: #10b981;
      }
      &.sell {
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

  .type-radio-group {
    width: 100%;
    display: inline-flex;
    flex-wrap: wrap;
    gap: 10px;

    .el-radio-button {
      :deep(.el-radio-button__inner) {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 10px 20px !important;
      }
    }
  }

  .select-option {
    display: flex;
    align-items: center;
    gap: 8px;
  }
}
</style>
