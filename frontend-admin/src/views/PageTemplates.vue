<template>
  <div class="templates-page">
    <!-- 页面头部 -->
    <div class="page-header">
      <div class="header-content">
        <div class="header-icon">
          <el-icon><Document /></el-icon>
        </div>
        <div class="header-text">
          <h2>页面模板</h2>
          <p>可视化编辑游戏中的页面渲染模板</p>
        </div>
      </div>
      <div class="header-stats">
        <div class="stat-item">
          <span class="stat-value">{{ list.filter(t => t.is_system).length }}</span>
          <span class="stat-label">系统模板</span>
        </div>
        <div class="stat-item">
          <span class="stat-value">{{ list.filter(t => !t.is_system).length }}</span>
          <span class="stat-label">自定义模板</span>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-header">
        <span class="title">
          <el-icon><Document /></el-icon>
          模板列表
        </span>
        <el-button type="primary" @click="handleAdd">
          <el-icon><Plus /></el-icon> 新增模板
        </el-button>
      </div>
      
      <el-table :data="list" v-loading="loading" stripe class="template-table">
        <el-table-column label="模板" min-width="220">
          <template #default="{ row }">
            <div class="template-cell">
              <div class="template-icon" :class="{ system: row.is_system }">
                <el-icon v-if="row.is_system"><Lock /></el-icon>
                <el-icon v-else><Document /></el-icon>
              </div>
              <div class="template-info">
                <span class="template-name">{{ row.name }}</span>
                <code class="template-code">{{ row.code }}</code>
              </div>
            </div>
          </template>
        </el-table-column>
        <el-table-column prop="is_system" label="类型" width="100">
          <template #default="{ row }">
            <el-tag :type="row.is_system ? 'warning' : 'success'" size="small">
              {{ row.is_system ? '系统' : '自定义' }}
            </el-tag>
          </template>
        </el-table-column>
        <el-table-column prop="description" label="描述" min-width="200">
          <template #default="{ row }">
            <span v-if="row.description">{{ row.description }}</span>
            <span v-else class="text-muted">暂无描述</span>
          </template>
        </el-table-column>
        <el-table-column label="可用变量" min-width="220">
          <template #default="{ row }">
            <div class="var-tags" v-if="row.variables?.length">
              <el-tag v-for="v in row.variables.slice(0, 5)" :key="v" size="small" type="info" class="var-tag">
                {{ v }}
              </el-tag>
              <el-tag v-if="row.variables.length > 5" size="small" type="info">
                +{{ row.variables.length - 5 }}
              </el-tag>
            </div>
            <span v-else class="text-muted">无变量</span>
          </template>
        </el-table-column>
        <el-table-column label="操作" fixed="right" width="150">
          <template #default="{ row }">
            <el-button type="primary" link @click="handleEdit(row)">编辑</el-button>
            <el-button type="success" link @click="handlePreview(row)">预览</el-button>
            <el-popconfirm v-if="!row.is_system" title="确定删除该模板？" @confirm="handleDelete(row.id)">
              <template #reference>
                <el-button type="danger" link>删除</el-button>
              </template>
            </el-popconfirm>
          </template>
        </el-table-column>
      </el-table>
    </div>
  </div>

  <!-- 可视化编辑对话框 -->
  <el-dialog v-model="dialogVisible" :title="form.id ? '编辑模板' : '新增模板'" width="1100px" class="template-dialog" top="3vh">
    <div class="editor-layout">
      <!-- 左侧：基本信息和变量面板 -->
      <div class="editor-sidebar">
        <el-form ref="formRef" :model="form" :rules="rules" label-position="top" size="default">
          <div class="sidebar-section">
            <div class="section-header">
              <el-icon><Document /></el-icon>
              <span>基本信息</span>
            </div>
            <el-form-item label="模板代码" prop="code">
              <el-input v-model="form.code" placeholder="如: game_main" :disabled="form.is_system" />
            </el-form-item>
            <el-form-item label="模板名称" prop="name">
              <el-input v-model="form.name" placeholder="如: 游戏主页" />
            </el-form-item>
            <el-form-item label="描述">
              <el-input v-model="form.description" placeholder="模板用途说明" />
            </el-form-item>
          </div>

          <div class="sidebar-section">
            <div class="section-header">
              <div class="header-left">
                <el-icon><Collection /></el-icon>
                <span>可用变量</span>
              </div>
              <el-button type="primary" size="small" @click="addVariable">
                <el-icon><Plus /></el-icon> 添加
              </el-button>
            </div>
            <div class="variable-list">
              <div v-for="(v, i) in form.variables" :key="i" class="variable-item">
                <el-input v-model="form.variables[i]" size="small" placeholder="变量名" />
                <el-button type="primary" size="small" @click="insertVariable(v)" title="插入到模板">
                  <el-icon><Right /></el-icon>
                </el-button>
                <el-button type="danger" size="small" @click="removeVariable(i)">
                  <el-icon><Delete /></el-icon>
                </el-button>
              </div>
              <div v-if="!form.variables?.length" class="empty-vars">
                <el-icon><Plus /></el-icon>
                <span>点击"添加"创建变量</span>
              </div>
            </div>
          </div>

          <div class="sidebar-section">
            <div class="section-header">
              <el-icon><MagicStick /></el-icon>
              <span>快捷插入</span>
            </div>
            <div class="quick-insert">
              <el-button size="small" @click="insertText('{{#if condition}}')">条件开始</el-button>
              <el-button size="small" @click="insertText('{{/if}}')">条件结束</el-button>
              <el-button size="small" @click="insertText('{{#each items}}')">循环开始</el-button>
              <el-button size="small" @click="insertText('{{/each}}')">循环结束</el-button>
              <el-button size="small" @click="insertText('━━━━━━━━━━')">分隔线</el-button>
            </div>
          </div>
        </el-form>
      </div>

      <!-- 右侧：编辑器和预览 -->
      <div class="editor-main">
        <el-tabs v-model="activeTab" class="editor-tabs">
          <el-tab-pane label="可视化编辑" name="visual">
            <div class="visual-editor">
              <div class="editor-toolbar">
                <el-button-group>
                  <el-button size="small" @click="formatBold"><strong>B</strong></el-button>
                  <el-button size="small" @click="insertText('\n')">换行</el-button>
                </el-button-group>
                <span class="toolbar-hint">点击左侧变量可快速插入</span>
              </div>
              <el-input
                ref="editorRef"
                v-model="form.content"
                type="textarea"
                :rows="18"
                placeholder="在此编辑模板内容，使用 {{变量名}} 插入变量"
                class="content-editor"
                @select="handleSelect"
              />
            </div>
          </el-tab-pane>
          <el-tab-pane label="实时预览" name="preview">
            <div class="preview-panel">
              <div class="preview-header">
                <span>预览效果</span>
                <el-button size="small" @click="refreshPreview">
                  <el-icon><Refresh /></el-icon> 刷新
                </el-button>
              </div>
              <div class="preview-config">
                <span class="config-label">预览数据：</span>
                <el-input v-model="previewDataText" type="textarea" :rows="3" placeholder='{"变量名": "值"}' size="small" />
              </div>
              <div class="preview-content">
                <pre>{{ renderedPreview }}</pre>
              </div>
            </div>
          </el-tab-pane>
          <el-tab-pane label="源代码" name="source">
            <el-input
              v-model="form.content"
              type="textarea"
              :rows="20"
              class="source-editor"
              placeholder="直接编辑模板源代码"
            />
          </el-tab-pane>
        </el-tabs>
      </div>
    </div>
    <template #footer>
      <el-button @click="dialogVisible = false">取消</el-button>
      <el-button type="primary" @click="submitForm" :loading="saving">
        <el-icon><Check /></el-icon> 保存模板
      </el-button>
    </template>
  </el-dialog>

  <!-- 预览对话框 -->
  <el-dialog v-model="previewDialogVisible" title="模板预览" width="600px">
    <div class="preview-dialog-content">
      <pre>{{ previewContent }}</pre>
    </div>
  </el-dialog>
</template>

<script setup>
import { ref, reactive, computed, onMounted, nextTick } from 'vue'
import { pageTemplateApi } from '@/api'
import { ElMessage } from 'element-plus'
import { Document, Plus, Edit, Delete, Lock, View, Check, Right, Refresh, Collection, MagicStick } from '@element-plus/icons-vue'

const loading = ref(false)
const saving = ref(false)
const list = ref([])
const dialogVisible = ref(false)
const previewDialogVisible = ref(false)
const previewContent = ref('')
const formRef = ref()
const editorRef = ref()
const activeTab = ref('visual')

const defaultForm = { id: 0, code: '', name: '', content: '', variables: [], description: '', is_system: 0 }
const form = reactive({ ...defaultForm })
const rules = {
  code: [{ required: true, message: '请输入模板代码', trigger: 'blur' }],
  name: [{ required: true, message: '请输入模板名称', trigger: 'blur' }]
}

// 预览数据
const previewData = ref({})
const previewDataText = computed({
  get: () => JSON.stringify(previewData.value, null, 2),
  set: val => { try { previewData.value = JSON.parse(val) } catch {} }
})

// 渲染预览
const renderedPreview = computed(() => {
  let content = form.content || ''
  // 替换变量
  for (const [key, value] of Object.entries(previewData.value)) {
    content = content.replace(new RegExp(`\\{\\{${key}\\}\\}`, 'g'), value)
  }
  // 处理未替换的变量显示为占位符
  content = content.replace(/\{\{(\w+)\}\}/g, '[$1]')
  return content
})

const fetchData = async () => {
  loading.value = true
  try {
    const res = await pageTemplateApi.list()
    list.value = res.data
  } finally {
    loading.value = false
  }
}

const handleAdd = () => {
  Object.assign(form, { ...defaultForm, variables: [] })
  previewData.value = {}
  activeTab.value = 'visual'
  dialogVisible.value = true
}

const handleEdit = (row) => {
  Object.assign(form, { ...row, variables: row.variables || [] })
  // 生成预览数据
  const data = {}
  for (const v of form.variables || []) {
    data[v] = `[${v}示例]`
  }
  previewData.value = data
  activeTab.value = 'visual'
  dialogVisible.value = true
}

const handlePreview = (row) => {
  let content = row.content || ''
  // 用示例数据替换变量
  for (const v of row.variables || []) {
    content = content.replace(new RegExp(`\\{\\{${v}\\}\\}`, 'g'), `[${v}]`)
  }
  previewContent.value = content
  previewDialogVisible.value = true
}

const submitForm = async () => {
  await formRef.value.validate()
  saving.value = true
  try {
    if (form.id) {
      await pageTemplateApi.update(form.id, form)
    } else {
      await pageTemplateApi.create(form)
    }
    ElMessage.success('保存成功')
    dialogVisible.value = false
    fetchData()
  } finally {
    saving.value = false
  }
}

const handleDelete = async (id) => {
  await pageTemplateApi.delete(id)
  ElMessage.success('删除成功')
  fetchData()
}

// 变量管理
const addVariable = () => {
  if (!form.variables) form.variables = []
  form.variables.push('')
}

const removeVariable = (index) => {
  form.variables.splice(index, 1)
}

const insertVariable = (varName) => {
  insertText(`{{${varName}}}`)
}

const insertText = (text) => {
  const textarea = editorRef.value?.$el?.querySelector('textarea')
  if (textarea) {
    const start = textarea.selectionStart
    const end = textarea.selectionEnd
    const before = form.content.substring(0, start)
    const after = form.content.substring(end)
    form.content = before + text + after
    nextTick(() => {
      textarea.focus()
      textarea.setSelectionRange(start + text.length, start + text.length)
    })
  } else {
    form.content += text
  }
}

const formatBold = () => {
  insertText('【】')
}

const refreshPreview = () => {
  // 触发重新计算
  const temp = previewData.value
  previewData.value = { ...temp }
}

const handleSelect = () => {}

onMounted(fetchData)
</script>

<style scoped lang="scss">
.templates-page {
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
        h2 { margin: 0 0 4px 0; font-size: 22px; font-weight: 600; color: white; }
        p { margin: 0; opacity: 0.85; font-size: 14px; color: white; }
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

  .template-cell {
    display: flex;
    align-items: center;
    gap: 12px;

    .template-icon {
      width: 40px;
      height: 40px;
      border-radius: 10px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 18px;
      background: linear-gradient(135deg, #10b981 0%, #059669 100%);
      color: white;

      &.system {
        background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
      }
    }

    .template-info {
      display: flex;
      flex-direction: column;
      gap: 4px;

      .template-name { font-weight: 500; color: var(--text-primary); }
      .template-code {
        font-size: 12px;
        color: var(--text-secondary);
        background: var(--bg-secondary);
        padding: 2px 6px;
        border-radius: 4px;
        font-family: var(--font-mono);
      }
    }
  }

  .var-tags {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
  }

  .text-muted { color: var(--text-muted); font-size: 13px; }
}

.template-dialog {
  .editor-layout {
    display: flex;
    gap: 20px;
    min-height: 500px;
  }

  .editor-sidebar {
    width: 320px;
    flex-shrink: 0;
    border-right: 1px solid var(--border-color);
    padding-right: 24px;
    overflow-y: auto;
    max-height: 650px;

    .sidebar-section {
      margin-bottom: 28px;

      .section-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 14px;
        font-weight: 600;
        color: var(--text-primary);
        margin-bottom: 16px;
        padding-bottom: 12px;
        border-bottom: 2px solid var(--primary-bg);
        
        .el-icon {
          margin-right: 8px;
          color: var(--primary-color);
        }
        
        .header-left {
          display: flex;
          align-items: center;
        }
      }
    }

    .variable-list {
      .variable-item {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 10px;
        padding: 10px 12px;
        background: var(--bg-secondary);
        border-radius: 8px;
        transition: all 0.2s;

        &:hover {
          background: var(--primary-bg);
        }

        .el-input { 
          flex: 1;
          
          :deep(.el-input__wrapper) {
            background: var(--card-bg);
          }
        }
        
        .el-button {
          padding: 6px 8px;
        }
      }

      .empty-vars {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 8px;
        text-align: center;
        color: var(--text-secondary);
        font-size: 13px;
        padding: 32px 16px;
        background: var(--bg-secondary);
        border-radius: 10px;
        border: 2px dashed var(--border-color);
        
        .el-icon {
          font-size: 24px;
          color: var(--text-secondary);
        }
      }
    }

    .quick-insert {
      display: flex;
      flex-wrap: wrap;
      gap: 8px;

      .el-button { 
        font-size: 12px;
        border-radius: 6px;
        padding: 8px 14px;
      }
    }
  }

  .editor-main {
    flex: 1;
    min-width: 0;

    .editor-tabs {
      height: 100%;

      :deep(.el-tabs__content) {
        height: calc(100% - 40px);
      }

      :deep(.el-tab-pane) {
        height: 100%;
      }
    }

    .visual-editor {
      height: 100%;
      display: flex;
      flex-direction: column;

      .editor-toolbar {
        display: flex;
        align-items: center;
        gap: 16px;
        padding: 8px 0;
        margin-bottom: 8px;
        border-bottom: 1px solid var(--border-light);

        .toolbar-hint {
          font-size: 12px;
          color: var(--text-muted);
        }
      }

      .content-editor {
        flex: 1;

        :deep(textarea) {
          font-family: 'JetBrains Mono', 'Courier New', monospace;
          font-size: 14px;
          line-height: 1.8;
          height: 100% !important;
        }
      }
    }

    .preview-panel {
      height: 100%;
      display: flex;
      flex-direction: column;

      .preview-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding-bottom: 12px;
        margin-bottom: 12px;
        border-bottom: 1px solid var(--border-light);
        font-weight: 600;
      }

      .preview-config {
        margin-bottom: 12px;

        .config-label {
          font-size: 12px;
          color: var(--text-secondary);
          display: block;
          margin-bottom: 6px;
        }
      }

      .preview-content {
        flex: 1;
        background: #1a1a2e;
        border-radius: 8px;
        padding: 16px;
        overflow: auto;

        pre {
          margin: 0;
          color: #e8e8e8;
          font-family: 'JetBrains Mono', monospace;
          font-size: 14px;
          line-height: 1.8;
          white-space: pre-wrap;
        }
      }
    }

    .source-editor {
      :deep(textarea) {
        font-family: 'JetBrains Mono', monospace;
        font-size: 13px;
        line-height: 1.6;
      }
    }
  }
}

.preview-dialog-content {
  background: #1a1a2e;
  border-radius: 8px;
  padding: 20px;
  max-height: 400px;
  overflow: auto;

  pre {
    margin: 0;
    color: #e8e8e8;
    font-family: 'JetBrains Mono', monospace;
    font-size: 14px;
    line-height: 1.8;
    white-space: pre-wrap;
  }
}
</style>
