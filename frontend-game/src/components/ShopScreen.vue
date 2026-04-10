<template>
  <div class="shop-overlay" @click.self="$emit('close')">
    <div class="shop-dialog">
      <!-- 商店头部 -->
      <div class="shop-header">
        <div class="shop-banner">
          <span class="shop-icon">🏪</span>
          <div class="shop-info">
            <h2 class="shop-name">{{ shopName }}</h2>
            <span class="shop-tag">商店</span>
          </div>
        </div>
        <button class="close-btn" @click="$emit('close')">✕</button>
      </div>

      <!-- 金币显示 -->
      <div class="gold-bar">
        <span class="gold-icon">💰</span>
        <span class="gold-label">持有金币</span>
        <span class="gold-amount">{{ playerGold }}</span>
      </div>

      <!-- 标签切换 -->
      <div class="tab-bar">
        <button 
          class="tab-btn" 
          :class="{ active: activeTab === 'buy' }"
          @click="activeTab = 'buy'"
        >
          <span>🛒</span> 购买
        </button>
        <button 
          class="tab-btn" 
          :class="{ active: activeTab === 'sell' }"
          @click="activeTab = 'sell'"
        >
          <span>💵</span> 出售
        </button>
      </div>

      <!-- 商品列表 -->
      <div class="items-container">
        <!-- 购买列表 -->
        <div v-if="activeTab === 'buy'" class="items-list">
          <div v-if="items.length === 0" class="empty-state">
            <span class="empty-icon">📦</span>
            <p>商店暂无商品</p>
          </div>
          <div 
            v-for="item in items" 
            :key="item.code"
            class="item-card"
            :class="{ disabled: item.price_buy > playerGold }"
            @click="selectItem(item, 'buy')"
          >
            <div class="item-icon">{{ getItemIcon(item) }}</div>
            <div class="item-info">
              <div class="item-name">{{ item.name }}</div>
              <div class="item-desc">{{ item.description || '暂无描述' }}</div>
            </div>
            <div class="item-price buy">
              <span class="price-icon">💰</span>
              <span class="price-value">{{ item.price_buy }}</span>
            </div>
          </div>
        </div>

        <!-- 出售列表 -->
        <div v-else class="items-list">
          <div v-if="inventory.length === 0" class="empty-state">
            <span class="empty-icon">🎒</span>
            <p>背包空空如也</p>
          </div>
          <div 
            v-for="inv in sellableItems" 
            :key="inv.item.code"
            class="item-card"
            @click="selectItem(inv.item, 'sell', inv.quantity)"
          >
            <div class="item-icon">{{ getItemIcon(inv.item) }}</div>
            <div class="item-info">
              <div class="item-name">{{ inv.item.name }} <span class="item-qty">x{{ inv.quantity }}</span></div>
              <div class="item-desc">{{ inv.item.description || '暂无描述' }}</div>
            </div>
            <div class="item-price sell">
              <span class="price-icon">💵</span>
              <span class="price-value">{{ inv.item.price_sell }}</span>
            </div>
          </div>
        </div>
      </div>

      <!-- 交易确认对话框 -->
      <div v-if="selectedItem" class="confirm-overlay" @click.self="selectedItem = null">
        <div class="confirm-dialog">
          <div class="confirm-header">
            <span class="confirm-icon">{{ getItemIcon(selectedItem) }}</span>
            <div class="confirm-info">
              <h3>{{ selectedItem.name }}</h3>
              <span class="confirm-action">{{ tradeType === 'buy' ? '购买' : '出售' }}</span>
            </div>
          </div>
          
          <div class="confirm-body">
            <p class="confirm-desc">{{ selectedItem.description || '暂无描述' }}</p>
            
            <div class="quantity-control">
              <span class="qty-label">数量</span>
              <div class="qty-buttons">
                <button class="qty-btn" @click="changeQuantity(-1)">-</button>
                <span class="qty-value">{{ tradeQuantity }}</span>
                <button class="qty-btn" @click="changeQuantity(1)">+</button>
              </div>
            </div>
            
            <div class="price-summary">
              <span class="summary-label">{{ tradeType === 'buy' ? '总价' : '收益' }}</span>
              <span class="summary-value">
                <span class="price-icon">💰</span>
                {{ totalPrice }}
              </span>
            </div>
          </div>
          
          <div class="confirm-footer">
            <button class="cancel-btn" @click="selectedItem = null">取消</button>
            <button 
              class="confirm-btn" 
              :class="tradeType"
              :disabled="tradeType === 'buy' && totalPrice > playerGold"
              @click="confirmTrade"
            >
              {{ tradeType === 'buy' ? '购买' : '出售' }}
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue'

const props = defineProps({
  shopName: String,
  items: Array,
  inventory: Array,
  playerGold: Number
})

const emit = defineEmits(['close', 'buy', 'sell'])

const activeTab = ref('buy')
const selectedItem = ref(null)
const tradeType = ref('buy')
const tradeQuantity = ref(1)
const maxQuantity = ref(99)

const sellableItems = computed(() => {
  return props.inventory.filter(inv => inv.item.price_sell > 0)
})

const totalPrice = computed(() => {
  if (!selectedItem.value) return 0
  const price = tradeType.value === 'buy' 
    ? selectedItem.value.price_buy 
    : selectedItem.value.price_sell
  return price * tradeQuantity.value
})

function selectItem(item, type, quantity = 99) {
  selectedItem.value = item
  tradeType.value = type
  tradeQuantity.value = 1
  maxQuantity.value = type === 'buy' 
    ? Math.floor(props.playerGold / item.price_buy) || 1
    : quantity
}

function changeQuantity(delta) {
  const newQty = tradeQuantity.value + delta
  if (newQty >= 1 && newQty <= maxQuantity.value) {
    tradeQuantity.value = newQty
  }
}

function confirmTrade() {
  if (tradeType.value === 'buy') {
    emit('buy', selectedItem.value.code, tradeQuantity.value)
  } else {
    emit('sell', selectedItem.value.code, tradeQuantity.value)
  }
  selectedItem.value = null
}

function getItemIcon(item) {
  if (item.code?.includes('sword') || item.code?.includes('bow') || item.code?.includes('staff')) return '⚔️'
  if (item.code?.includes('armor') || item.code?.includes('shield') || item.code?.includes('helm')) return '🛡️'
  if (item.code?.includes('potion')) return '🧪'
  if (item.code?.includes('ring') || item.code?.includes('amulet')) return '💍'
  if (item.code?.includes('bread') || item.code?.includes('meat') || item.code?.includes('food')) return '🍖'
  return '📦'
}
</script>

<style scoped>
.shop-overlay {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0, 0, 0, 0.85);
  backdrop-filter: blur(8px);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 200;
  padding: 16px;
}

.shop-dialog {
  background: var(--bg-secondary);
  border: 1px solid var(--border);
  border-radius: 20px;
  width: 100%;
  max-width: 420px;
  max-height: 85vh;
  display: flex;
  flex-direction: column;
  overflow: hidden;
  animation: shopIn 0.3s ease;
}

@keyframes shopIn {
  from { opacity: 0; transform: scale(0.95) translateY(20px); }
  to { opacity: 1; transform: scale(1) translateY(0); }
}

.shop-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 16px;
  background: linear-gradient(135deg, rgba(99, 102, 241, 0.2) 0%, rgba(139, 92, 246, 0.2) 100%);
  border-bottom: 1px solid var(--border);
}

.shop-banner {
  display: flex;
  align-items: center;
  gap: 12px;
}

.shop-icon {
  font-size: 36px;
}

.shop-name {
  font-size: 18px;
  font-weight: 700;
  color: var(--text-primary);
  margin: 0;
}

.shop-tag {
  font-size: 11px;
  background: var(--info);
  color: white;
  padding: 2px 8px;
  border-radius: 10px;
}

.close-btn {
  width: 36px;
  height: 36px;
  background: rgba(0, 0, 0, 0.3);
  border: none;
  border-radius: 50%;
  color: white;
  font-size: 16px;
  cursor: pointer;
  transition: all 0.2s;
}

.close-btn:hover {
  background: var(--accent);
}

.gold-bar {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 12px 16px;
  background: rgba(251, 191, 36, 0.1);
  border-bottom: 1px solid var(--border);
}

.gold-icon { font-size: 20px; }
.gold-label { font-size: 13px; color: var(--text-secondary); flex: 1; }
.gold-amount { font-size: 18px; font-weight: 700; color: var(--warning); }

.tab-bar {
  display: flex;
  padding: 12px 16px;
  gap: 10px;
  border-bottom: 1px solid var(--border);
}

.tab-btn {
  flex: 1;
  padding: 10px;
  background: var(--bg-card);
  border: 1px solid var(--border);
  border-radius: 10px;
  color: var(--text-secondary);
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
}

.tab-btn.active {
  background: var(--accent);
  border-color: var(--accent);
  color: white;
}

.items-container {
  flex: 1;
  overflow-y: auto;
  padding: 12px;
}

.items-list {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.empty-state {
  text-align: center;
  padding: 40px 20px;
  color: var(--text-secondary);
}

.empty-icon { font-size: 48px; opacity: 0.5; }
.empty-state p { margin: 12px 0 0; }

.item-card {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px;
  background: var(--bg-card);
  border: 1px solid var(--border);
  border-radius: 12px;
  cursor: pointer;
  transition: all 0.2s;
}

.item-card:hover {
  border-color: var(--accent);
  transform: translateX(4px);
}

.item-card.disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.item-icon {
  width: 44px;
  height: 44px;
  background: var(--bg-secondary);
  border-radius: 10px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 22px;
  flex-shrink: 0;
}

.item-info { flex: 1; min-width: 0; }
.item-name { font-size: 14px; font-weight: 600; color: var(--text-primary); }
.item-qty { font-size: 12px; color: var(--text-secondary); margin-left: 4px; }
.item-desc { font-size: 12px; color: var(--text-secondary); margin-top: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

.item-price {
  display: flex;
  align-items: center;
  gap: 4px;
  padding: 6px 10px;
  border-radius: 8px;
  font-weight: 700;
  font-size: 14px;
}

.item-price.buy { background: rgba(251, 191, 36, 0.15); color: var(--warning); }
.item-price.sell { background: rgba(34, 197, 94, 0.15); color: var(--success); }
.price-icon { font-size: 14px; }

/* 确认对话框 */
.confirm-overlay {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0, 0, 0, 0.7);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 20px;
}

.confirm-dialog {
  background: var(--bg-secondary);
  border: 1px solid var(--border);
  border-radius: 16px;
  width: 100%;
  max-width: 320px;
  animation: confirmIn 0.2s ease;
}

@keyframes confirmIn {
  from { opacity: 0; transform: scale(0.9); }
  to { opacity: 1; transform: scale(1); }
}

.confirm-header {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 16px;
  border-bottom: 1px solid var(--border);
}

.confirm-icon {
  width: 48px;
  height: 48px;
  background: var(--bg-card);
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 24px;
}

.confirm-info h3 { font-size: 16px; margin: 0 0 4px; color: var(--text-primary); }
.confirm-action { font-size: 12px; color: var(--text-secondary); }

.confirm-body { padding: 16px; }
.confirm-desc { font-size: 13px; color: var(--text-secondary); margin: 0 0 16px; line-height: 1.5; }

.quantity-control {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 16px;
}

.qty-label { font-size: 14px; color: var(--text-primary); }

.qty-buttons {
  display: flex;
  align-items: center;
  gap: 12px;
}

.qty-btn {
  width: 32px;
  height: 32px;
  background: var(--bg-card);
  border: 1px solid var(--border);
  border-radius: 8px;
  color: var(--text-primary);
  font-size: 18px;
  cursor: pointer;
  transition: all 0.2s;
}

.qty-btn:hover { background: var(--accent); border-color: var(--accent); color: white; }
.qty-value { font-size: 18px; font-weight: 700; color: var(--text-primary); min-width: 30px; text-align: center; }

.price-summary {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 12px;
  background: var(--bg-card);
  border-radius: 10px;
}

.summary-label { font-size: 14px; color: var(--text-secondary); }
.summary-value { font-size: 18px; font-weight: 700; color: var(--warning); display: flex; align-items: center; gap: 4px; }

.confirm-footer {
  display: flex;
  gap: 10px;
  padding: 16px;
  border-top: 1px solid var(--border);
}

.cancel-btn, .confirm-btn {
  flex: 1;
  padding: 12px;
  border: none;
  border-radius: 10px;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s;
}

.cancel-btn { background: var(--bg-card); color: var(--text-primary); }
.cancel-btn:hover { background: var(--border); }

.confirm-btn.buy { background: var(--warning); color: #000; }
.confirm-btn.sell { background: var(--success); color: white; }
.confirm-btn:disabled { opacity: 0.5; cursor: not-allowed; }
.confirm-btn:not(:disabled):hover { transform: translateY(-1px); box-shadow: 0 4px 12px rgba(0,0,0,0.2); }
</style>
