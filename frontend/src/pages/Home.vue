<template>
  <div>
    <SiteNav />

    <div class="page">
      <h2>首页概览</h2>
      <div v-if="loading">加载中...</div>
      <div v-else class="content">
        <section class="card">
          <div class="card-title">资产</div>
          <div v-if="assetLoading">加载中...</div>
          <div v-else class="grid">
            <div class="tile">
              <div class="tile-k">最后入金时间</div>
              <div class="tile-v">{{ asset?.last_deposit_at || '-' }}</div>
            </div>
            <div class="tile">
              <div class="tile-k">更新时间</div>
              <div class="tile-v">{{ asset?.updated_at || '-' }}</div>
            </div>
          </div>
        </section>

        <section class="card">
          <div class="card-title">入金提交（标准 300）</div>
          <div class="form">
            <label class="label">
              <span class="label-text">交易哈希 tx_hash</span>
              <input
                v-model.trim="depositTxHash"
                class="input"
                placeholder="请输入链上交易哈希（唯一）"
                data-testid="deposit-tx-hash"
              />
            </label>
            <label class="label">
              <span class="label-text">备注（可选）</span>
              <input v-model.trim="depositRemark" class="input" placeholder="备注" data-testid="deposit-remark" />
            </label>
            <label class="label">
              <span class="label-text">凭证文件（可选：jpg/png/pdf，≤5MB）</span>
              <input class="input" type="file" @change="onDepositFileChange" data-testid="deposit-proof" />
            </label>

            <div class="actions">
              <button
                class="btn primary"
                type="button"
                :disabled="depositSubmitting || !depositTxHash"
                @click="submitDeposit"
                data-testid="deposit-submit"
              >
                {{ depositSubmitting ? '提交中...' : '提交入金' }}
              </button>
              <button class="btn" type="button" :disabled="depositSubmitting" @click="refreshAll">
                刷新数据
              </button>
            </div>

            <div v-if="depositResult" class="result">
              <div>入金提交结果：{{ depositResult.message }}</div>
              <div v-if="depositResult.deposit_id">deposit_id：{{ depositResult.deposit_id }}</div>
              <div v-if="depositResult.status">状态：{{ depositResult.status }}</div>
            </div>
            <div v-if="depositError" class="error">{{ depositError }}</div>
          </div>
        </section>

        <section class="card">
          <div class="card-title">账户</div>
          <div class="kv">
            <div class="k">用户ID</div>
            <div class="v">{{ summary.user_id }}</div>
          </div>
          <div class="kv">
            <div class="k">激活状态</div>
            <div class="v">{{ summary.is_activated ? '已激活' : '未激活' }}</div>
          </div>
        </section>

        <section class="card">
          <div class="card-title">邀请码</div>
          <div v-if="inviteLoading">加载中...</div>
          <div v-else class="grid">
            <div class="tile">
              <div class="tile-k">我的邀请码</div>
              <div class="tile-v">{{ invite?.invite_code || '-' }}</div>
            </div>
            <div class="tile">
              <div class="tile-k">直推人数</div>
              <div class="tile-v">{{ invite?.direct_count ?? '-' }}</div>
            </div>
          </div>
          <div class="actions" style="margin-top: 10px">
            <button class="btn" type="button" :disabled="!invite?.invite_code" @click="copyInviteCode">
              复制邀请码
            </button>
            <button class="btn" type="button" :disabled="!invite?.invite_code" @click="copyInviteLink">
              复制注册链接
            </button>
          </div>
          <div v-if="inviteError" class="error">{{ inviteError }}</div>
        </section>

        <section v-if="isAdmin" class="card">
          <div class="card-title">管理员工具</div>
          <div class="form">
            <label class="label">
              <span class="label-text">确认入金 deposit_id</span>
              <input
                v-model.trim="adminConfirmDepositId"
                class="input"
                placeholder="请输入 deposit_id"
                data-testid="admin-confirm-id"
              />
            </label>
            <div class="actions">
              <button
                class="btn primary"
                type="button"
                :disabled="adminSubmitting || !adminConfirmDepositId"
                @click="confirmDeposit"
                data-testid="admin-confirm-submit"
              >
                {{ adminSubmitting ? '确认中...' : '确认入金' }}
              </button>
            </div>
            <div v-if="adminResult" class="result">{{ adminResult }}</div>
            <div v-if="adminError" class="error">{{ adminError }}</div>
          </div>
        </section>

        <section v-if="isAdmin" class="card">
          <div class="card-title">项目利润结算</div>
          <div class="form">
            <label class="label">
              <span class="label-text">项目 ID project_id</span>
              <input
                v-model.trim="profitProjectId"
                class="input"
                placeholder="请输入项目 ID"
                data-testid="profit-project-id"
              />
            </label>
            <label class="label">
              <span class="label-text">净利润 profit_amount</span>
              <input
                v-model.number="profitAmount"
                class="input"
                type="number"
                min="0.01"
                step="0.01"
                placeholder="例如 100"
                data-testid="profit-amount"
              />
            </label>
            <div class="actions">
              <button
                class="btn primary"
                type="button"
                :disabled="profitSubmitting || !profitProjectId || !profitAmount"
                @click="settleProjectProfit"
                data-testid="profit-submit"
              >
                {{ profitSubmitting ? '结算中...' : '结算项目利润' }}
              </button>
            </div>
            <div v-if="profitResult" class="result" data-testid="profit-result">
              <div>已结算：project_id={{ profitResult.project_id }} profit_amount={{ profitResult.profit_amount }}</div>
              <pre class="json">{{ JSON.stringify(profitResult.distribution_json, null, 2) }}</pre>
            </div>
            <div v-if="profitError" class="error" data-testid="profit-error">{{ profitError }}</div>
          </div>
        </section>

        <section v-if="isAdmin" class="card">
          <div class="card-title">项目审核</div>
          <div class="form">
            <label class="label">
              <span class="label-text">筛选状态</span>
              <select v-model="adminProjectStatus" class="input" @change="loadAdminProjects">
                <option value="pending">pending</option>
                <option value="approved">approved</option>
                <option value="rejected">rejected</option>
                <option value="in_progress">in_progress</option>
                <option value="completed">completed</option>
              </select>
            </label>

            <div class="actions">
              <button class="btn" type="button" :disabled="adminProjectsLoading" @click="loadAdminProjects">
                {{ adminProjectsLoading ? '加载中...' : '刷新列表' }}
              </button>
            </div>

            <div v-if="adminProjectsError" class="error">{{ adminProjectsError }}</div>

            <div v-if="adminProjects.length" class="table">
              <div class="row head">
                <div>ID</div>
                <div>名称</div>
                <div>Owner</div>
                <div>状态</div>
                <div>操作</div>
              </div>
              <div v-for="p in adminProjects" :key="p.id" class="row">
                <div>{{ p.id }}</div>
                <div class="name" :title="p.description">{{ p.name }}</div>
                <div>{{ p.owner?.id }} {{ p.owner?.name }}</div>
                <div>{{ p.status }}</div>
                <div class="ops">
                  <button
                    class="btn primary"
                    type="button"
                    :disabled="adminProjectsActionLoading"
                    @click="approveProject(p.id)"
                  >
                    通过并公开
                  </button>
                  <button class="btn" type="button" :disabled="adminProjectsActionLoading" @click="rejectProject(p.id)">
                    拒绝
                  </button>
                  <button class="btn" type="button" :disabled="adminProjectsActionLoading" @click="openEditProject(p)">
                    编辑
                  </button>
                </div>
              </div>
            </div>
            <div v-else-if="!adminProjectsLoading" class="hint">暂无数据</div>

            <div v-if="editingProject" class="edit">
              <div class="edit-title">编辑项目：ID {{ editingProject.id }}</div>
              <div class="form">
                <label class="label">
                  <span class="label-text">状态</span>
                  <select v-model="editForm.status" class="input">
                    <option value="draft">draft</option>
                    <option value="pending">pending</option>
                    <option value="approved">approved</option>
                    <option value="rejected">rejected</option>
                    <option value="in_progress">in_progress</option>
                    <option value="completed">completed</option>
                  </select>
                </label>
                <label class="label">
                  <span class="label-text">审核额度 approved_amount</span>
                  <input v-model.number="editForm.approved_amount" class="input" type="number" min="0" step="0.01" />
                </label>
                <label class="label">
                  <span class="label-text">进度 progress_percent（0-100）</span>
                  <input v-model.number="editForm.progress_percent" class="input" type="number" min="0" max="100" step="1" />
                </label>
                <label class="label">
                  <span class="label-text">是否公开 public_visible</span>
                  <select v-model="editForm.public_visible" class="input">
                    <option :value="true">true</option>
                    <option :value="false">false</option>
                  </select>
                </label>
                <label class="label">
                  <span class="label-text">里程碑 milestones_json（JSON 数组，可留空）</span>
                  <textarea v-model.trim="editMilestonesText" class="input textarea"></textarea>
                </label>
                <div class="actions">
                  <button class="btn primary" type="button" :disabled="adminProjectsActionLoading" @click="saveEditProject">
                    保存
                  </button>
                  <button class="btn" type="button" :disabled="adminProjectsActionLoading" @click="closeEditProject">
                    取消
                  </button>
                </div>
                <div class="actions">
                  <input v-model.number="preInvestAmount" class="input" type="number" min="0.01" step="0.01" />
                  <button class="btn primary" type="button" :disabled="adminProjectsActionLoading" @click="addPreInvest">
                    追加预投
                  </button>
                </div>
                <div v-if="editError" class="error">{{ editError }}</div>
              </div>
            </div>
          </div>
        </section>

        <section v-if="isAdmin" class="card">
          <div class="card-title">投资页面管理</div>
          <div class="form">
            <div class="actions">
              <button class="btn" type="button" :disabled="investPageLoading" @click="loadInvestPageAdmin">
                {{ investPageLoading ? '加载中...' : '刷新' }}
              </button>
              <button class="btn primary" type="button" :disabled="investPageSaving" @click="saveInvestPageAdmin">
                {{ investPageSaving ? '保存中...' : '保存草稿' }}
              </button>
              <button class="btn primary" type="button" :disabled="investPagePublishing" @click="publishInvestPageAdmin">
                {{ investPagePublishing ? '发布中...' : '发布' }}
              </button>
            </div>

            <label class="label">
              <span class="label-text">页面标题</span>
              <input v-model.trim="investPageDraft.title" class="input" placeholder="例如 投资中心" />
            </label>
            <label class="label">
              <span class="label-text">页面描述</span>
              <textarea v-model.trim="investPageDraft.description" class="input textarea" placeholder="页面描述"></textarea>
            </label>
            <label class="label">
              <span class="label-text">展示图片（可选）</span>
              <input class="input" type="file" @change="onInvestHeroFileChange" />
              <div v-if="investPageDraft.hero_image" class="hint">已上传：{{ investPageDraft.hero_image }}</div>
            </label>

            <div class="rule">
              <div class="rule-title">内容块</div>
              <div class="actions" style="margin-top: 8px">
                <button class="btn" type="button" @click="addInvestTextBlock">添加文本块</button>
                <button class="btn" type="button" @click="addInvestImageBlock">添加图片块</button>
              </div>
              <div v-if="investBlocks.length" class="form">
                <div v-for="(b, idx) in investBlocks" :key="b._key" class="edit">
                  <div class="actions" style="justify-content: space-between">
                    <div class="hint">#{{ idx + 1 }} 类型：{{ b.type }}</div>
                    <div class="actions">
                      <button class="btn" type="button" :disabled="idx === 0" @click="moveInvestBlock(idx, -1)">上移</button>
                      <button
                        class="btn"
                        type="button"
                        :disabled="idx === investBlocks.length - 1"
                        @click="moveInvestBlock(idx, 1)"
                      >
                        下移
                      </button>
                      <button class="btn" type="button" @click="removeInvestBlock(idx)">删除</button>
                    </div>
                  </div>
                  <label class="label">
                    <span class="label-text">标题</span>
                    <input v-model.trim="b.title" class="input" />
                  </label>
                  <label v-if="b.type === 'text'" class="label">
                    <span class="label-text">文本</span>
                    <textarea v-model.trim="b.text" class="input textarea"></textarea>
                  </label>
                  <label v-else class="label">
                    <span class="label-text">图片</span>
                    <input class="input" type="file" @change="(e) => onInvestBlockFileChange(e, idx)" />
                    <div v-if="b.image" class="hint">已上传：{{ b.image }}</div>
                  </label>
                </div>
              </div>
              <div v-else class="hint">暂无内容块</div>
            </div>

            <div v-if="investPagePublished" class="rule">
              <div class="rule-title">当前已发布</div>
              <div class="rule-text">{{ investPagePublished.title }}</div>
              <div class="hint">发布于：{{ investPagePublished.created_at }}</div>
            </div>

            <div v-if="investPageVersions.length" class="rule">
              <div class="rule-title">历史记录（最近 20 条）</div>
              <div class="table">
                <div class="row head" style="grid-template-columns: 80px 120px 1fr 200px">
                  <div>ID</div>
                  <div>动作</div>
                  <div>标题</div>
                  <div>时间</div>
                </div>
                <div v-for="v in investPageVersions" :key="v.id" class="row" style="grid-template-columns: 80px 120px 1fr 200px">
                  <div>{{ v.id }}</div>
                  <div>{{ v.action }}</div>
                  <div class="name">{{ v.title }}</div>
                  <div>{{ v.created_at }}</div>
                </div>
              </div>
            </div>

            <div v-if="investPageMsg" class="result">{{ investPageMsg }}</div>
            <div v-if="investPageError" class="error">{{ investPageError }}</div>
          </div>
        </section>

        <section class="card">
          <div class="card-title">资金池</div>
          <div class="grid">
            <div class="tile">
              <div class="tile-k">创业池余额</div>
              <div class="tile-v">{{ summary.startup_pool_balance }}</div>
            </div>
            <div class="tile">
              <div class="tile-k">慈善池余额</div>
              <div class="tile-v">{{ summary.charity_pool_balance }}</div>
            </div>
            <div class="tile">
              <div class="tile-k">分润池余额</div>
              <div class="tile-v">{{ summary.commission_pool_balance }}</div>
            </div>
            <div class="tile">
              <div class="tile-k">平台留存余额</div>
              <div class="tile-v">{{ summary.platform_retain_balance }}</div>
            </div>
          </div>

          <div v-if="Number(summary.reserve_pool_balance) !== 0" class="hint">
            兼容字段：旧数据 reserve_pool_balance={{ summary.reserve_pool_balance }}
          </div>
        </section>

        <section class="card">
          <div class="card-title">规则摘要</div>
          <div class="rule">
            <div class="rule-title">入金（基准 300）资金拆分</div>
            <div class="rule-text">创业池 30% / 慈善池 3% / 分润池 57% / 平台留存 10%</div>
          </div>
          <div class="rule">
            <div class="rule-title">入金分润（7 级）</div>
            <div class="rule-text">1级20% / 2级8% / 3级8% / 4级6% / 5级5% / 6级5% / 7级5%</div>
            <div class="hint">推荐链不足 7 级，缺口归平台账户（ID=1）</div>
          </div>
          <div class="rule">
            <div class="rule-title">项目净利润分配</div>
            <div class="rule-text">本人 50% / 上级分润 37% / 创业预备池 10% / 慈善基金 3%</div>
            <div class="hint">上级分润按 1~9 级费率分配，不足层级缺口归平台</div>
          </div>
        </section>
      </div>
    </div>

    <SiteFooter />
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { request } from '../utils/request'
import SiteFooter from '../components/SiteFooter.vue'
import SiteNav from '../components/SiteNav.vue'
import { useAuthStore } from '../stores/auth'

const summary = ref({})
const loading = ref(true)
const asset = ref(null)
const assetLoading = ref(true)
const invite = ref(null)
const inviteLoading = ref(true)
const inviteError = ref('')

const authStore = useAuthStore()
const isAdmin = computed(() => Number(authStore.userInfo?.id) === 1)

const depositTxHash = ref('')
const depositRemark = ref('')
const depositProofFile = ref(null)
const depositSubmitting = ref(false)
const depositResult = ref(null)
const depositError = ref('')

const adminConfirmDepositId = ref('')
const adminSubmitting = ref(false)
const adminResult = ref('')
const adminError = ref('')

const profitProjectId = ref('')
const profitAmount = ref(100)
const profitSubmitting = ref(false)
const profitResult = ref(null)
const profitError = ref('')

const adminProjectStatus = ref('pending')
const adminProjects = ref([])
const adminProjectsLoading = ref(false)
const adminProjectsActionLoading = ref(false)
const adminProjectsError = ref('')
const editingProject = ref(null)
const editForm = ref({
  status: 'pending',
  approved_amount: 0,
  progress_percent: 0,
  public_visible: false
})
const editMilestonesText = ref('[]')
const editError = ref('')
const preInvestAmount = ref(100)

const investPageLoading = ref(false)
const investPageSaving = ref(false)
const investPagePublishing = ref(false)
const investPageError = ref('')
const investPageMsg = ref('')
const investPageDraft = ref({
  title: '',
  description: '',
  hero_image: '',
  blocks_json: []
})
const investPagePublished = ref(null)
const investPageVersions = ref([])
const investBlocks = ref([])

const loadSummary = async () => {
  summary.value = await request.get('/home/summary')
}

const loadAsset = async () => {
  asset.value = await request.get('/user/asset')
}

const loadInvite = async () => {
  inviteError.value = ''
  inviteLoading.value = true
  try {
    invite.value = await request.get('/user/invite')
  } catch (e) {
    inviteError.value = e?.message || '加载失败'
  } finally {
    inviteLoading.value = false
  }
}

const copyInviteCode = async () => {
  const code = invite.value?.invite_code
  if (!code) return
  try {
    await navigator.clipboard.writeText(code)
  } catch (_) {
  }
}

const copyInviteLink = async () => {
  const code = invite.value?.invite_code
  if (!code) return
  const link = `${window.location.origin}/register?invite_code=${encodeURIComponent(code)}`
  try {
    await navigator.clipboard.writeText(link)
  } catch (_) {
  }
}

const loadAdminProjects = async () => {
  if (!isAdmin.value) return
  adminProjectsError.value = ''
  adminProjectsLoading.value = true
  try {
    const res = await request.get(`/admin/projects?status=${encodeURIComponent(adminProjectStatus.value)}`)
    adminProjects.value = res.items || []
  } catch (e) {
    adminProjectsError.value = e?.message || '加载失败'
  } finally {
    adminProjectsLoading.value = false
  }
}

const approveProject = async (id) => {
  adminProjectsError.value = ''
  adminProjectsActionLoading.value = true
  try {
    await request.post(`/admin/projects/${id}/approve`, { public_visible: true })
    await loadAdminProjects()
  } catch (e) {
    adminProjectsError.value = e?.message || '操作失败'
  } finally {
    adminProjectsActionLoading.value = false
  }
}

const rejectProject = async (id) => {
  adminProjectsError.value = ''
  adminProjectsActionLoading.value = true
  try {
    await request.post(`/admin/projects/${id}/reject`, {})
    await loadAdminProjects()
  } catch (e) {
    adminProjectsError.value = e?.message || '操作失败'
  } finally {
    adminProjectsActionLoading.value = false
  }
}

const openEditProject = (p) => {
  editingProject.value = p
  editError.value = ''
  editForm.value = {
    status: p.status || 'pending',
    approved_amount: Number(p.approved_amount || 0),
    progress_percent: Number(p.progress_percent || 0),
    public_visible: Boolean(p.public_visible)
  }
  const m = Array.isArray(p.milestones_json) ? p.milestones_json : []
  editMilestonesText.value = JSON.stringify(m, null, 2)
}

const closeEditProject = () => {
  editingProject.value = null
  editError.value = ''
}

const saveEditProject = async () => {
  if (!editingProject.value) return
  editError.value = ''
  adminProjectsActionLoading.value = true
  try {
    let milestones = null
    const text = String(editMilestonesText.value || '').trim()
    if (text) {
      milestones = JSON.parse(text)
    }
    await request.patch(`/admin/projects/${editingProject.value.id}`, {
      status: editForm.value.status,
      approved_amount: Number(editForm.value.approved_amount || 0),
      progress_percent: Number(editForm.value.progress_percent || 0),
      public_visible: Boolean(editForm.value.public_visible),
      milestones_json: milestones
    })
    await loadAdminProjects()
    closeEditProject()
  } catch (e) {
    editError.value = e?.message || '保存失败'
  } finally {
    adminProjectsActionLoading.value = false
  }
}

const addPreInvest = async () => {
  if (!editingProject.value) return
  editError.value = ''
  adminProjectsActionLoading.value = true
  try {
    const amount = Number(preInvestAmount.value)
    await request.post(`/admin/projects/${editingProject.value.id}/pre-invest`, { amount })
    await loadAdminProjects()
    closeEditProject()
  } catch (e) {
    editError.value = e?.message || '预投失败'
  } finally {
    adminProjectsActionLoading.value = false
  }
}

const normalizeInvestBlocks = () =>
  (investBlocks.value || []).map((b, idx) => ({
    type: b.type,
    title: b.title || '',
    text: b.type === 'text' ? b.text || '' : '',
    image: b.type === 'image' ? b.image || '' : '',
    order: idx + 1
  }))

const loadInvestPageAdmin = async () => {
  investPageError.value = ''
  investPageMsg.value = ''
  investPageLoading.value = true
  try {
    const res = await request.get('/admin/invest-page')
    investPageDraft.value = {
      title: res.draft?.title || '',
      description: res.draft?.description || '',
      hero_image: res.draft?.hero_image || '',
      blocks_json: Array.isArray(res.draft?.blocks_json) ? res.draft.blocks_json : []
    }
    investPagePublished.value = res.published || null
    investPageVersions.value = res.versions || []
    investBlocks.value = (investPageDraft.value.blocks_json || []).map((b, idx) => ({
      _key: `${Date.now()}_${idx}_${Math.random().toString(16).slice(2)}`,
      type: b.type || 'text',
      title: b.title || '',
      text: b.text || '',
      image: b.image || ''
    }))
  } catch (e) {
    investPageError.value = e?.message || '加载失败'
  } finally {
    investPageLoading.value = false
  }
}

const saveInvestPageAdmin = async () => {
  investPageError.value = ''
  investPageMsg.value = ''
  investPageSaving.value = true
  try {
    const payload = {
      title: investPageDraft.value.title || '投资中心',
      description: investPageDraft.value.description || '',
      hero_image: investPageDraft.value.hero_image || null,
      blocks_json: normalizeInvestBlocks()
    }
    await request.put('/admin/invest-page', payload)
    investPageMsg.value = '已保存'
    await loadInvestPageAdmin()
  } catch (e) {
    investPageError.value = e?.message || '保存失败'
  } finally {
    investPageSaving.value = false
  }
}

const publishInvestPageAdmin = async () => {
  investPageError.value = ''
  investPageMsg.value = ''
  investPagePublishing.value = true
  try {
    await request.post('/admin/invest-page/publish', {})
    investPageMsg.value = '已发布'
    await loadInvestPageAdmin()
  } catch (e) {
    investPageError.value = e?.message || '发布失败'
  } finally {
    investPagePublishing.value = false
  }
}

const uploadInvestImage = async (file) => {
  const fd = new FormData()
  fd.append('file', file)
  const res = await request.post('/admin/invest-page/upload-image', fd)
  return res.path
}

const onInvestHeroFileChange = async (e) => {
  const file = e?.target?.files?.[0]
  if (!file) return
  investPageError.value = ''
  try {
    const path = await uploadInvestImage(file)
    investPageDraft.value.hero_image = path
  } catch (err) {
    investPageError.value = err?.message || '上传失败'
  }
}

const onInvestBlockFileChange = async (e, idx) => {
  const file = e?.target?.files?.[0]
  if (!file) return
  investPageError.value = ''
  try {
    const path = await uploadInvestImage(file)
    investBlocks.value[idx].image = path
  } catch (err) {
    investPageError.value = err?.message || '上传失败'
  }
}

const addInvestTextBlock = () => {
  investBlocks.value.push({
    _key: `${Date.now()}_${Math.random().toString(16).slice(2)}`,
    type: 'text',
    title: '',
    text: '',
    image: ''
  })
}

const addInvestImageBlock = () => {
  investBlocks.value.push({
    _key: `${Date.now()}_${Math.random().toString(16).slice(2)}`,
    type: 'image',
    title: '',
    text: '',
    image: ''
  })
}

const moveInvestBlock = (idx, delta) => {
  const next = idx + delta
  if (next < 0 || next >= investBlocks.value.length) return
  const items = [...investBlocks.value]
  const tmp = items[idx]
  items[idx] = items[next]
  items[next] = tmp
  investBlocks.value = items
}

const removeInvestBlock = (idx) => {
  investBlocks.value.splice(idx, 1)
}
const refreshAll = async () => {
  loading.value = true
  assetLoading.value = true
  inviteLoading.value = true
  try {
    await Promise.all([loadSummary(), loadAsset(), loadInvite()])
    await loadAdminProjects()
  } finally {
    loading.value = false
    assetLoading.value = false
    inviteLoading.value = false
  }
}

onMounted(() => {
  if (isAdmin.value) loadInvestPageAdmin()
})

const onDepositFileChange = (e) => {
  const file = e?.target?.files?.[0]
  depositProofFile.value = file || null
}

const submitDeposit = async () => {
  depositError.value = ''
  depositResult.value = null
  depositSubmitting.value = true
  try {
    const fd = new FormData()
    fd.append('tx_hash', depositTxHash.value)
    if (depositRemark.value) fd.append('remark', depositRemark.value)
    if (depositProofFile.value) fd.append('proof_file', depositProofFile.value)
    const res = await request.post('/deposits', fd)
    depositResult.value = {
      message: '入金提交成功，等待审核',
      deposit_id: res.deposit_id,
      status: res.status
    }
    adminConfirmDepositId.value = String(res.deposit_id || '')
    await refreshAll()
  } catch (e) {
    depositError.value = e?.message || '入金提交失败'
  } finally {
    depositSubmitting.value = false
  }
}

const confirmDeposit = async () => {
  adminError.value = ''
  adminResult.value = ''
  adminSubmitting.value = true
  try {
    const id = String(adminConfirmDepositId.value).trim()
    await request.post(`/admin/deposits/${id}/confirm`)
    adminResult.value = '入金确认成功，已触发分润与资金拆分'
    await refreshAll()
  } catch (e) {
    adminError.value = e?.message || '入金确认失败'
  } finally {
    adminSubmitting.value = false
  }
}

const settleProjectProfit = async () => {
  profitError.value = ''
  profitResult.value = null
  profitSubmitting.value = true
  try {
    const projectId = String(profitProjectId.value).trim()
    const amount = Number(profitAmount.value)
    const res = await request.post(`/admin/projects/${projectId}/profits/settle`, {
      profit_amount: amount
    })
    profitResult.value = res.project_profit
    await refreshAll()
  } catch (e) {
    profitError.value = e?.message || '结算失败'
  } finally {
    profitSubmitting.value = false
  }
}

onMounted(async () => {
  await refreshAll()
})
</script>

<style scoped>
.page {
  padding: 88px 16px 16px;
  max-width: 980px;
  margin: 0 auto;
}

.content {
  display: grid;
  grid-template-columns: 1fr;
  gap: 12px;
}

.card {
  border: 1px solid #e5e7eb;
  border-radius: 10px;
  padding: 12px;
  background: #fff;
}

.card-title {
  font-weight: 700;
  margin-bottom: 10px;
}

.kv {
  display: grid;
  grid-template-columns: 110px 1fr;
  gap: 10px;
  padding: 6px 0;
}

.k {
  color: #6b7280;
}

.v {
  color: #111827;
  font-weight: 600;
}

.grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 10px;
}

.tile {
  border: 1px solid #f3f4f6;
  border-radius: 10px;
  padding: 10px;
  background: #fafafa;
}

.tile-k {
  color: #6b7280;
  font-size: 12px;
}

.tile-v {
  margin-top: 6px;
  font-weight: 800;
  font-size: 18px;
}

.form {
  margin-top: 6px;
  display: grid;
  gap: 10px;
}

.label {
  display: grid;
  gap: 6px;
}

.label-text {
  color: #6b7280;
  font-size: 12px;
}

.input {
  border: 1px solid #e5e7eb;
  border-radius: 10px;
  padding: 10px 12px;
  outline: none;
}

.input:focus {
  border-color: #3b82f6;
}

.actions {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
}

.btn {
  border: 1px solid #e5e7eb;
  border-radius: 10px;
  padding: 10px 14px;
  background: #fff;
  cursor: pointer;
}

.btn.primary {
  background: #2563eb;
  border-color: #2563eb;
  color: #fff;
}

.btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.error {
  color: #d32f2f;
}

.result {
  color: #111827;
  font-size: 13px;
  background: #f8fafc;
  border: 1px solid #e5e7eb;
  border-radius: 10px;
  padding: 10px 12px;
}

.json {
  margin: 8px 0 0;
  white-space: pre-wrap;
  word-break: break-word;
  font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, 'Liberation Mono', 'Courier New', monospace;
  font-size: 12px;
  line-height: 1.4;
}

.table {
  border: 1px solid #e5e7eb;
  border-radius: 10px;
  overflow: hidden;
}

.row {
  display: grid;
  grid-template-columns: 60px 1.5fr 1fr 120px 1.6fr;
  gap: 10px;
  padding: 10px 12px;
  border-top: 1px solid #f3f4f6;
  align-items: center;
}

.row.head {
  border-top: none;
  background: #f9fafb;
  font-weight: 700;
}

.name {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.ops {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
}

.edit {
  margin-top: 12px;
  border: 1px solid #e5e7eb;
  border-radius: 10px;
  padding: 12px;
  background: #fff;
}

.edit-title {
  font-weight: 700;
  margin-bottom: 10px;
}

.textarea {
  min-height: 160px;
  font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, 'Liberation Mono', 'Courier New', monospace;
  font-size: 12px;
  line-height: 1.4;
}

.rule {
  padding: 8px 0;
}

.rule-title {
  font-weight: 700;
}

.rule-text {
  color: #111827;
  margin-top: 4px;
}

.hint {
  color: #6b7280;
  font-size: 12px;
  margin-top: 6px;
}

@media (min-width: 720px) {
  .content {
    grid-template-columns: 1fr 1fr;
  }
  .card:nth-child(3) {
    grid-column: 1 / -1;
  }
}
</style>
