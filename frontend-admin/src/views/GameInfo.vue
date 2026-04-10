<template>
  <div class="page-container">
    <!-- 页面头部 -->
    <div class="page-header">
      <div class="header-info">
        <h2 class="page-title">
          <span class="icon primary"><el-icon><Setting /></el-icon></span>
          游戏基本信息
        </h2>
        <p class="page-desc">配置游戏的基础信息和核心参数</p>
      </div>
    </div>

    <div class="content-grid">
      <!-- 基础设置卡片 -->
      <div class="card animate-fade-in">
        <div class="card-header">
          <div class="title">
            <span class="icon primary"><el-icon><Edit /></el-icon></span>
            基础设置
          </div>
        </div>
        <el-form ref="formRef" :model="form" label-width="120px" v-loading="loading" label-position="top">
          <el-form-item label="游戏名称" prop="name" :rules="[{ required: true, message: '请输入游戏名称' }]">
            <el-input v-model="form.name" placeholder="请输入游戏名称" maxlength="100" show-word-limit size="large" />
          </el-form-item>
          <el-form-item label="游戏简介" prop="description">
            <el-input v-model="form.description" type="textarea" :rows="4" placeholder="请输入游戏简介，向玩家介绍你的游戏" />
          </el-form-item>
          <el-form-item label="升级公式" prop="level_formula">
            <el-input v-model="form.level_formula" placeholder="例如: exp >= level * 100" size="large">
              <template #suffix>
                <el-tooltip content="可用变量: exp(经验值), level(当前等级)" placement="top">
                  <el-icon class="help-icon"><QuestionFilled /></el-icon>
                </el-tooltip>
              </template>
            </el-input>
            <div class="form-tip">定义玩家升级所需的经验值计算公式</div>
          </el-form-item>
        </el-form>
      </div>

      <!-- 高级设置卡片 -->
      <div class="card animate-fade-in" style="animation-delay: 0.1s">
        <div class="card-header">
          <div class="title">
            <span class="icon warning"><el-icon><Tools /></el-icon></span>
            高级设置
          </div>
        </div>
        <el-form :model="form" label-position="top" v-loading="loading">
          <el-row :gutter="24">
            <el-col :span="12">
              <el-form-item label="最大等级">
                <el-input-number v-model="form.settings.max_level" :min="1" :max="9999" size="large" style="width: 100%" />
                <div class="form-tip">玩家可达到的最高等级</div>
              </el-form-item>
            </el-col>
            <el-col :span="12">
              <el-form-item label="初始地图ID">
                <el-input-number v-model="form.settings.start_map" :min="1" size="large" style="width: 100%" />
                <div class="form-tip">新玩家进入游戏的起始地图</div>
              </el-form-item>
            </el-col>
          </el-row>
        </el-form>
      </div>
    </div>

    <!-- 底部操作栏 -->
    <div class="action-bar">
      <el-button type="primary" size="large" @click="handleSave" :loading="saving">
        <el-icon><Check /></el-icon> 保存设置
      </el-button>
      <el-button size="large" @click="fetchData(true)">
        <el-icon><Refresh /></el-icon> 重置
      </el-button>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { gameInfoApi } from '@/api'
import { ElMessage } from 'element-plus'
import { Setting, Edit, Tools, Check, Refresh, QuestionFilled } from '@element-plus/icons-vue'

const formRef = ref()
const loading = ref(false)
const saving = ref(false)
const form = reactive({
  name: '',
  description: '',
  level_formula: '',
  settings: { max_level: 100, start_map: 1 }
})

const fetchData = async (showMessage = false) => {
  loading.value = true
  try {
    const res = await gameInfoApi.get()
    Object.assign(form, res.data)
    if (!form.settings) form.settings = { max_level: 100, start_map: 1 }
    if (showMessage) ElMessage.success('数据已刷新')
  } finally {
    loading.value = false
  }
}

const handleSave = async () => {
  await formRef.value.validate()
  saving.value = true
  try {
    await gameInfoApi.update(form)
    ElMessage.success('保存成功')
  } finally {
    saving.value = false
  }
}

onMounted(fetchData)
</script>

<style lang="scss" scoped>
.page-container {
  width: 100%;
}

.page-header {
  margin-bottom: 32px;

  .page-title {
    font-size: 24px;
    font-weight: 700;
    color: var(--text-primary);
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 8px;

    .icon {
      width: 40px;
      height: 40px;
      border-radius: 10px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 20px;

      &.primary {
        background: var(--primary-bg);
        color: var(--primary-color);
      }
    }
  }

  .page-desc {
    color: var(--text-secondary);
    font-size: 14px;
    margin-left: 52px;
  }
}

.content-grid {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.form-tip {
  font-size: 12px;
  color: var(--text-secondary);
  margin-top: 6px;
}

.help-icon {
  color: var(--text-secondary);
  cursor: help;
}

.action-bar {
  margin-top: 32px;
  padding-top: 24px;
  border-top: 1px solid var(--border-light);
  display: flex;
  gap: 12px;
}

:deep(.el-form-item__label) {
  font-weight: 600;
  color: var(--text-primary);
}
</style>
