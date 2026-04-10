<template>
  <div class="inventory-screen">
    <!-- 背包头部 -->
    <div class="inventory-header">
      <div class="header-left">
        <span class="header-icon">🎒</span>
        <h2 class="header-title">背包</h2>
      </div>
      <div class="gold-display">
        <span class="gold-icon">💰</span>
        <span class="gold-amount">{{ gold }}</span>
      </div>
    </div>

    <!-- 物品网格 -->
    <div class="inventory-grid" v-if="items.length > 0">
      <div 
        v-for="inv in items" 
        :key="inv.item.id"
        class="item-card"
        @click="handleItemClick(inv)"
      >
        <div class="item-icon">{{ getItemIcon(inv.item) }}</div>
        <div class="item-info">
          <div class="item-name">{{ inv.item.name }}</div>
          <div class="item-qty">x{{ inv.quantity }}</div>
        </div>
        <div class="item-rarity" :class="getRarityClass(inv.item)"></div>
      </div>
    </div>

    <!-- 空背包提示 -->
    <div v-else class="empty-state">
      <div class="empty-icon">📦</div>
      <p class="empty-text">背包空空如也</p>
      <p class="empty-hint">去探索世界收集物品吧！</p>
    </div>

    <!-- 物品详情对话框 -->
    <div v-if="selectedItem" class="dialog-overlay" @click.self="selectedItem = null">
      <div class="item-dialog">
        <div class="item-dialog-header">
          <span class="dialog-item-icon">{{ getItemIcon(selectedItem.item) }}</span>
          <div class="dialog-item-info">
            <h3 class="dialog-item-name">{{ selectedItem.item.name }}</h3>
            <span class="dialog-item-type">{{ getItemType(selectedItem.item) }}</span>
          </div>
          <button class="close-btn" @click="selectedItem = null">✕</button>
        </div>
        
        <div class="item-dialog-body">
          <p class="item-description">{{ selectedItem.item.description || '一件神秘的物品...' }}</p>
          
          <div class="item-stats" v-if="selectedItem.item.effect_formula">
            <div class="stat-row">
              <span class="stat-label">效果</span>
              <span class="stat-value effect">{{ selectedItem.item.effect_formula }}</span>
            </div>
          </div>
          
          <div class="item-quantity">
            <span>持有数量</span>
            <span class="quantity-value">{{ selectedItem.quantity }}</span>
          </div>
        </div>
        
        <div class="item-dialog-footer">
          <button 
            v-if="isConsumable(selectedItem.item)"
            class="use-btn" 
            @click="useItem"
          >
            <span>🧪</span> 使用
          </button>
          <button class="cancel-btn" @click="selectedItem = null">
            关闭
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'

const props = defineProps({
  items: Array,
  gold: Number
})

const emit = defineEmits(['use-item'])

const selectedItem = ref(null)

function handleItemClick(inv) {
  selectedItem.value = inv
}

function isConsumable(item) {
  return item.category_type === 'consumable' || item.effect_formula
}

function useItem() {
  if (selectedItem.value) {
    emit('use-item', selectedItem.value.item.code)
    selectedItem.value = null
  }
}

function getItemIcon(item) {
  const icons = {
    'consumable': '🧪',
    'weapon': '⚔️',
    'armor': '🛡️',
    'accessory': '💍',
    'material': '🔮',
    'quest': '📜'
  }
  return icons[item.category_type] || '📦'
}

function getItemType(item) {
  const types = {
    'consumable': '消耗品',
    'weapon': '武器',
    'armor': '防具',
    'accessory': '饰品',
    'material': '材料',
    'quest': '任务物品'
  }
  return types[item.category_type] || '其他'
}

function getRarityClass(item) {
  return item.rarity || 'common'
}
</script>

<style scoped>
.inventory-screen {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

/* 头部 */
.inventory-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  background: var(--bg-secondary);
  border: 1px solid var(--border);
  border-radius: 12px;
  padding: 16px;
}

.header-left {
  display: flex;
  align-items: center;
  gap: 10px;
}

.header-icon {
  font-size: 24px;
}

.header-title {
  font-size: 18px;
  font-weight: 700;
  color: var(--text-primary);
  margin: 0;
}

.gold-display {
  display: flex;
  align-items: center;
  gap: 6px;
  background: rgba(251, 191, 36, 0.15);
  border: 1px solid rgba(251, 191, 36, 0.3);
  border-radius: 20px;
  padding: 6px 14px;
}

.gold-icon {
  font-size: 16px;
}

.gold-amount {
  font-size: 15px;
  font-weight: 700;
  color: var(--warning);
}

/* 物品网格 */
.inventory-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 10px;
}

@media (min-width: 500px) {
  .inventory-grid {
    grid-template-columns: repeat(3, 1fr);
  }
}

@media (min-width: 700px) {
  .inventory-grid {
    grid-template-columns: repeat(4, 1fr);
  }
}

.item-card {
  background: var(--bg-secondary);
  border: 1px solid var(--border);
  border-radius: 12px;
  padding: 14px;
  display: flex;
  align-items: center;
  gap: 12px;
  cursor: pointer;
  transition: all 0.2s ease;
  position: relative;
  overflow: hidden;
}

.item-card:hover {
  border-color: var(--accent);
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
}

.item-card:active {
  transform: translateY(0);
}

.item-icon {
  width: 40px;
  height: 40px;
  background: var(--bg-card);
  border-radius: 10px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 20px;
  flex-shrink: 0;
}

.item-info {
  flex: 1;
  min-width: 0;
}

.item-name {
  font-size: 14px;
  font-weight: 600;
  color: var(--text-primary);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.item-qty {
  font-size: 12px;
  color: var(--text-secondary);
  margin-top: 2px;
}

.item-rarity {
  position: absolute;
  top: 0;
  right: 0;
  width: 4px;
  height: 100%;
}

.item-rarity.common { background: var(--text-secondary); }
.item-rarity.uncommon { background: var(--success); }
.item-rarity.rare { background: var(--info); }
.item-rarity.epic { background: #a855f7; }
.item-rarity.legendary { background: var(--warning); }

/* 空状态 */
.empty-state {
  text-align: center;
  padding: 48px 24px;
  background: var(--bg-secondary);
  border: 1px dashed var(--border);
  border-radius: 12px;
}

.empty-icon {
  font-size: 48px;
  margin-bottom: 16px;
  opacity: 0.5;
}

.empty-text {
  font-size: 16px;
  color: var(--text-primary);
  margin: 0 0 8px 0;
}

.empty-hint {
  font-size: 13px;
  color: var(--text-secondary);
  margin: 0;
}

/* 物品详情对话框 */
.item-dialog {
  background: var(--bg-secondary);
  border: 1px solid var(--border);
  border-radius: 16px;
  width: 100%;
  max-width: 340px;
  overflow: hidden;
  animation: dialogIn 0.2s ease;
}

@keyframes dialogIn {
  from {
    opacity: 0;
    transform: scale(0.95);
  }
  to {
    opacity: 1;
    transform: scale(1);
  }
}

.item-dialog-header {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 16px;
  background: var(--bg-card);
  border-bottom: 1px solid var(--border);
}

.dialog-item-icon {
  width: 48px;
  height: 48px;
  background: var(--bg-secondary);
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 24px;
}

.dialog-item-info {
  flex: 1;
}

.dialog-item-name {
  font-size: 16px;
  font-weight: 700;
  color: var(--text-primary);
  margin: 0 0 4px 0;
}

.dialog-item-type {
  font-size: 12px;
  color: var(--text-secondary);
}

.close-btn {
  width: 32px;
  height: 32px;
  background: transparent;
  border: none;
  color: var(--text-secondary);
  font-size: 16px;
  cursor: pointer;
  border-radius: 8px;
  transition: all 0.2s;
}

.close-btn:hover {
  background: var(--bg-secondary);
  color: var(--text-primary);
}

.item-dialog-body {
  padding: 16px;
}

.item-description {
  font-size: 14px;
  color: var(--text-secondary);
  line-height: 1.6;
  margin: 0 0 16px 0;
}

.item-stats {
  background: var(--bg-card);
  border-radius: 10px;
  padding: 12px;
  margin-bottom: 12px;
}

.stat-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.stat-label {
  font-size: 13px;
  color: var(--text-secondary);
}

.stat-value.effect {
  font-size: 14px;
  font-weight: 600;
  color: var(--success);
}

.item-quantity {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: 13px;
  color: var(--text-secondary);
}

.quantity-value {
  font-weight: 700;
  color: var(--text-primary);
}

.item-dialog-footer {
  display: flex;
  gap: 10px;
  padding: 16px;
  border-top: 1px solid var(--border);
}

.use-btn, .cancel-btn {
  flex: 1;
  padding: 12px;
  border: none;
  border-radius: 10px;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
}

.use-btn {
  background: linear-gradient(135deg, var(--accent) 0%, var(--accent-light) 100%);
  color: white;
}

.use-btn:hover {
  transform: translateY(-1px);
  box-shadow: 0 4px 12px rgba(233, 69, 96, 0.3);
}

.cancel-btn {
  background: var(--bg-card);
  color: var(--text-primary);
}

.cancel-btn:hover {
  background: var(--border);
}
</style>
