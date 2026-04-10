<template>
  <div class="dialog-overlay" @click.self="$emit('close')">
    <div class="dialog-box">
      <!-- NPC 头像区域 -->
      <div class="npc-banner">
        <div class="banner-bg"></div>
        <div class="npc-avatar">
          <span class="avatar-icon">{{ getNpcIcon(title) }}</span>
          <div class="avatar-ring"></div>
        </div>
        <button class="close-btn" @click="$emit('close')">
          <span>✕</span>
        </button>
      </div>

      <!-- NPC 名称 -->
      <div class="npc-info">
        <h3 class="npc-name">{{ title }}</h3>
        <span class="npc-tag">NPC</span>
      </div>
      
      <!-- 对话内容 -->
      <div class="dialog-content-area">
        <div class="speech-bubble">
          <p class="speech-text">{{ content }}</p>
          <div class="speech-tail"></div>
        </div>
      </div>
      
      <!-- 选项区域 -->
      <div class="dialog-options">
        <button 
          v-for="(option, index) in options" 
          :key="option.type"
          class="option-btn"
          :style="{ animationDelay: index * 0.1 + 's' }"
          @click="$emit('select', option)"
        >
          <div class="option-icon-wrapper">
            <span class="option-icon">{{ getOptionIcon(option.type) }}</span>
          </div>
          <span class="option-text">{{ option.label }}</span>
          <span class="option-arrow">→</span>
        </button>
        
        <button class="leave-btn" @click="$emit('close')">
          <span class="leave-icon">👋</span>
          <span>离开对话</span>
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
defineProps({
  title: String,
  content: String,
  options: Array
})

defineEmits(['close', 'select'])

function getOptionIcon(type) {
  const icons = {
    shop: '🛒',
    quest: '📜',
    talk: '💬',
    trade: '🤝',
    heal: '💚',
    info: 'ℹ️',
    battle: '⚔️'
  }
  return icons[type] || '▶️'
}

function getNpcIcon(name) {
  if (name?.includes('村长') || name?.includes('长老')) return '👴'
  if (name?.includes('商人') || name?.includes('店')) return '🧑‍💼'
  if (name?.includes('战士') || name?.includes('守卫')) return '💂'
  if (name?.includes('法师') || name?.includes('魔法')) return '🧙'
  if (name?.includes('医') || name?.includes('治疗')) return '👨‍⚕️'
  if (name?.includes('铁匠')) return '⚒️'
  return '👤'
}
</script>

<style scoped>
.dialog-overlay {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0, 0, 0, 0.8);
  backdrop-filter: blur(8px);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 200;
  padding: 20px;
  animation: fadeIn 0.3s ease;
}

@keyframes fadeIn {
  from { opacity: 0; }
  to { opacity: 1; }
}

.dialog-box {
  background: linear-gradient(180deg, var(--bg-secondary) 0%, var(--bg-primary) 100%);
  border: 1px solid rgba(233, 69, 96, 0.2);
  border-radius: 24px;
  max-width: 420px;
  width: 100%;
  overflow: hidden;
  animation: dialogPop 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
  box-shadow: 
    0 25px 50px rgba(0, 0, 0, 0.5),
    0 0 100px rgba(233, 69, 96, 0.1),
    inset 0 1px 0 rgba(255, 255, 255, 0.05);
}

@keyframes dialogPop {
  0% {
    opacity: 0;
    transform: scale(0.8) translateY(20px);
  }
  100% {
    opacity: 1;
    transform: scale(1) translateY(0);
  }
}

/* NPC 头像横幅 */
.npc-banner {
  position: relative;
  height: 80px;
  display: flex;
  align-items: flex-end;
  justify-content: center;
  padding-bottom: 0;
}

.banner-bg {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: linear-gradient(135deg, var(--accent) 0%, #7c3aed 50%, var(--info) 100%);
  opacity: 0.3;
}

.banner-bg::after {
  content: '';
  position: absolute;
  bottom: 0;
  left: 0;
  right: 0;
  height: 40px;
  background: linear-gradient(to top, var(--bg-secondary), transparent);
}

.npc-avatar {
  position: relative;
  width: 88px;
  height: 88px;
  background: linear-gradient(135deg, var(--bg-card) 0%, var(--bg-secondary) 100%);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  transform: translateY(44px);
  z-index: 2;
  border: 4px solid var(--bg-secondary);
  box-shadow: 0 8px 24px rgba(0, 0, 0, 0.3);
}

.avatar-icon {
  font-size: 40px;
  z-index: 1;
}

.avatar-ring {
  position: absolute;
  top: -4px;
  left: -4px;
  right: -4px;
  bottom: -4px;
  border-radius: 50%;
  border: 2px solid transparent;
  background: linear-gradient(135deg, var(--accent), var(--info)) border-box;
  -webkit-mask: linear-gradient(#fff 0 0) padding-box, linear-gradient(#fff 0 0);
  mask: linear-gradient(#fff 0 0) padding-box, linear-gradient(#fff 0 0);
  -webkit-mask-composite: xor;
  mask-composite: exclude;
  animation: ringRotate 3s linear infinite;
}

@keyframes ringRotate {
  from { transform: rotate(0deg); }
  to { transform: rotate(360deg); }
}

.close-btn {
  position: absolute;
  top: 12px;
  right: 12px;
  width: 36px;
  height: 36px;
  background: rgba(0, 0, 0, 0.3);
  backdrop-filter: blur(4px);
  border: 1px solid rgba(255, 255, 255, 0.1);
  border-radius: 50%;
  color: white;
  font-size: 14px;
  cursor: pointer;
  transition: all 0.2s;
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 10;
}

.close-btn:hover {
  background: var(--accent);
  transform: rotate(90deg);
}

/* NPC 信息 */
.npc-info {
  text-align: center;
  padding: 52px 20px 16px;
}

.npc-name {
  font-size: 22px;
  font-weight: 700;
  color: var(--text-primary);
  margin: 0 0 8px 0;
}

.npc-tag {
  display: inline-block;
  background: linear-gradient(135deg, var(--accent) 0%, var(--accent-light) 100%);
  color: white;
  font-size: 11px;
  font-weight: 600;
  padding: 4px 12px;
  border-radius: 20px;
  letter-spacing: 1px;
}

/* 对话内容 */
.dialog-content-area {
  padding: 0 24px 20px;
}

.speech-bubble {
  position: relative;
  background: var(--bg-card);
  border: 1px solid var(--border);
  border-radius: 16px;
  padding: 20px;
}

.speech-text {
  font-size: 15px;
  color: var(--text-primary);
  line-height: 1.8;
  margin: 0;
  text-align: center;
}

.speech-tail {
  position: absolute;
  top: -10px;
  left: 50%;
  transform: translateX(-50%);
  width: 0;
  height: 0;
  border-left: 10px solid transparent;
  border-right: 10px solid transparent;
  border-bottom: 10px solid var(--bg-card);
}

.speech-tail::before {
  content: '';
  position: absolute;
  top: -1px;
  left: -11px;
  width: 0;
  height: 0;
  border-left: 11px solid transparent;
  border-right: 11px solid transparent;
  border-bottom: 11px solid var(--border);
  z-index: -1;
}

/* 选项区域 */
.dialog-options {
  padding: 0 24px 24px;
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.option-btn {
  display: flex;
  align-items: center;
  gap: 14px;
  width: 100%;
  padding: 14px 18px;
  background: linear-gradient(135deg, var(--bg-secondary) 0%, var(--bg-card) 100%);
  border: 1px solid var(--border);
  border-radius: 14px;
  color: var(--text-primary);
  font-size: 15px;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.3s ease;
  animation: optionSlide 0.4s ease backwards;
}

@keyframes optionSlide {
  from {
    opacity: 0;
    transform: translateX(-20px);
  }
  to {
    opacity: 1;
    transform: translateX(0);
  }
}

.option-btn:hover {
  background: linear-gradient(135deg, var(--accent) 0%, var(--accent-light) 100%);
  border-color: var(--accent);
  transform: translateX(6px);
  box-shadow: 0 4px 20px rgba(233, 69, 96, 0.3);
}

.option-icon-wrapper {
  width: 40px;
  height: 40px;
  background: var(--bg-primary);
  border-radius: 10px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  transition: all 0.3s;
}

.option-btn:hover .option-icon-wrapper {
  background: rgba(255, 255, 255, 0.2);
}

.option-icon {
  font-size: 20px;
}

.option-text {
  flex: 1;
  text-align: left;
}

.option-arrow {
  font-size: 18px;
  color: var(--text-secondary);
  transition: all 0.3s;
}

.option-btn:hover .option-arrow {
  color: white;
  transform: translateX(4px);
}

.leave-btn {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  width: 100%;
  padding: 14px;
  background: transparent;
  border: 1px dashed var(--border);
  border-radius: 14px;
  color: var(--text-secondary);
  font-size: 14px;
  cursor: pointer;
  transition: all 0.3s ease;
  margin-top: 6px;
}

.leave-btn:hover {
  background: rgba(255, 255, 255, 0.05);
  border-color: var(--text-secondary);
  border-style: solid;
  color: var(--text-primary);
}

.leave-icon {
  font-size: 18px;
}

/* 响应式 */
@media (min-width: 768px) {
  .dialog-box {
    max-width: 480px;
  }

  .npc-banner {
    height: 100px;
  }

  .npc-avatar {
    width: 100px;
    height: 100px;
    transform: translateY(50px);
  }

  .avatar-icon {
    font-size: 48px;
  }

  .npc-info {
    padding-top: 60px;
  }

  .npc-name {
    font-size: 26px;
  }

  .speech-text {
    font-size: 16px;
  }

  .option-btn {
    padding: 16px 20px;
  }
}
</style>
