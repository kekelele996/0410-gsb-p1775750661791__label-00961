<template>
  <div class="login-page">
    <div class="bg-decoration">
      <div class="circle circle-1"></div>
      <div class="circle circle-2"></div>
      <div class="circle circle-3"></div>
    </div>

    <div class="login-container">
      <div class="login-brand">
        <div class="brand-content">
          <div class="brand-logo">
            <div class="logo-icon">
              <el-icon><Aim /></el-icon>
            </div>
          </div>
          <h1 class="brand-title">游戏工坊</h1>
          <p class="brand-subtitle">WAP 纯文字游戏开发平台</p>
          
          <div class="features">
            <div class="feature-item">
              <div class="feature-icon"><el-icon><MagicStick /></el-icon></div>
              <div class="feature-text">
                <h4>可视化配置</h4>
                <p>无需编程，轻松创建游戏</p>
              </div>
            </div>
            <div class="feature-item">
              <div class="feature-icon"><el-icon><DataLine /></el-icon></div>
              <div class="feature-text">
                <h4>灵活公式系统</h4>
                <p>自定义属性与技能计算</p>
              </div>
            </div>
            <div class="feature-item">
              <div class="feature-icon"><el-icon><Monitor /></el-icon></div>
              <div class="feature-text">
                <h4>实时监控</h4>
                <p>全面的日志与数据分析</p>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="login-form-wrapper">
        <div class="login-form-container">
          <div class="form-header">
            <h2>欢迎回来</h2>
            <p>请登录您的管理员账户</p>
          </div>

          <el-form ref="formRef" :model="form" :rules="rules" @submit.prevent="handleLogin">
            <el-form-item prop="username">
              <el-input v-model="form.username" placeholder="用户名" size="large" :prefix-icon="User" />
            </el-form-item>
            <el-form-item prop="password">
              <el-input v-model="form.password" type="password" placeholder="密码" size="large" :prefix-icon="Lock" show-password />
            </el-form-item>
            <div class="form-options">
              <!-- 预留位置 -->
            </div>
            <el-form-item>
              <el-button type="primary" size="large" :loading="loading" native-type="submit" class="login-btn">
                {{ loading ? '登录中...' : '登 录' }}
              </el-button>
            </el-form-item>
          </el-form>
          <div class="form-footer"><p>默认账号: admin / admin123</p></div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { ElMessage } from 'element-plus'
import { User, Lock, Aim, MagicStick, DataLine, Monitor } from '@element-plus/icons-vue'

const router = useRouter()
const authStore = useAuthStore()
const formRef = ref()
const loading = ref(false)
const form = reactive({ username: '', password: '' })
const rules = {
  username: [{ required: true, message: '请输入用户名', trigger: 'blur' }],
  password: [{ required: true, message: '请输入密码', trigger: 'blur' }]
}

const handleLogin = async () => {
  await formRef.value.validate()
  loading.value = true
  try {
    await authStore.login(form.username, form.password)
    ElMessage.success('登录成功')
    // 等待 token 保存完成后再跳转
    await new Promise(resolve => setTimeout(resolve, 100))
    window.location.href = '/'
  } catch (e) {
    // 错误已在 request.js 中处理
  } finally {
    loading.value = false
  }
}
</script>

<style lang="scss" scoped>
.login-page {
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #0f172a 100%);
  position: relative;
  overflow: hidden;
}

.bg-decoration {
  position: absolute;
  inset: 0;
  .circle {
    position: absolute;
    border-radius: 50%;
    background: linear-gradient(135deg, rgba(99, 102, 241, 0.15) 0%, rgba(99, 102, 241, 0.05) 100%);
    animation: float 20s ease-in-out infinite;
    &.circle-1 { width: 600px; height: 600px; top: -200px; right: -100px; }
    &.circle-2 { width: 400px; height: 400px; bottom: -100px; left: -100px; animation-delay: -5s; }
    &.circle-3 { width: 300px; height: 300px; top: 50%; left: 30%; animation-delay: -10s; }
  }
}

@keyframes float {
  0%, 100% { transform: translate(0, 0); }
  50% { transform: translate(20px, -20px); }
}

.login-container {
  display: flex;
  width: 1000px;
  max-width: 95vw;
  min-height: 600px;
  background: rgba(255, 255, 255, 0.02);
  backdrop-filter: blur(20px);
  border-radius: 24px;
  border: 1px solid rgba(255, 255, 255, 0.1);
  overflow: hidden;
  box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
}

.login-brand {
  flex: 1;
  padding: 60px 50px;
  display: flex;
  flex-direction: column;
  justify-content: center;
  background: linear-gradient(135deg, rgba(99, 102, 241, 0.1) 0%, rgba(99, 102, 241, 0.05) 100%);
  border-right: 1px solid rgba(255, 255, 255, 0.1);

  .brand-logo .logo-icon {
    width: 64px;
    height: 64px;
    background: linear-gradient(135deg, #6366f1 0%, #818cf8 100%);
    border-radius: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    font-size: 28px;
    box-shadow: 0 8px 24px rgba(99, 102, 241, 0.4);
    margin-bottom: 24px;
  }

  .brand-title { font-size: 32px; font-weight: 700; color: #fff; margin-bottom: 8px; }
  .brand-subtitle { font-size: 16px; color: rgba(255, 255, 255, 0.6); margin-bottom: 48px; }

  .features { display: flex; flex-direction: column; gap: 24px; }
  .feature-item {
    display: flex;
    gap: 16px;
    .feature-icon {
      width: 44px;
      height: 44px;
      background: rgba(255, 255, 255, 0.1);
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      color: #818cf8;
      font-size: 20px;
    }
    .feature-text h4 { font-size: 14px; font-weight: 600; color: #fff; margin-bottom: 4px; }
    .feature-text p { font-size: 13px; color: rgba(255, 255, 255, 0.5); }
  }
}

.login-form-wrapper {
  flex: 1;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 60px 50px;
  background: #fff;
}

.login-form-container { width: 100%; max-width: 360px; }

.form-header {
  margin-bottom: 40px;
  h2 { font-size: 28px; font-weight: 700; color: #0f172a; margin-bottom: 8px; }
  p { font-size: 14px; color: #64748b; }
}

.form-options { display: none; }

.login-btn {
  width: 100%;
  height: 52px;
  font-size: 16px;
  font-weight: 600;
  border-radius: 12px;
  background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);
  border: none;
  box-shadow: 0 4px 14px rgba(99, 102, 241, 0.4);
}

.form-footer { margin-top: 32px; text-align: center; p { font-size: 12px; color: #94a3b8; } }

@media (max-width: 768px) {
  .login-container { flex-direction: column; }
  .login-brand { padding: 40px 30px; border-right: none; .features { display: none; } }
  .login-form-wrapper { padding: 40px 30px; }
}
</style>
