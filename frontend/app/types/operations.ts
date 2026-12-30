export interface Overview {
  kpis: {
    in_use: number
    stock: number
    part_stock: number
    subscriptions: number
    repairs: number
  }
  devices_by_division: { name: string, count: number }[]
  assets_by_category: { key: string, name: string, total: number, in_use: number, stock: number }[]
  parts_by_category: { name: string, quantity: number }[]
  software_by_division: { name: string, monthly: number, yearly: number }[]
  reminders: { id: number, days_before: number, due_on: string, subscription: string | null }[]
}

export interface Part {
  id: number
  code: string
  name: string
  serial: string | null
  barcode: string | null
  category: string
  company?: string
  spec: string | null
  quantity: number
  location: string | null
  assigned_to: string | null
  purchase_date: string | null
  notes: string | null
  images?: { id: number, name: string, url: string }[]
  print_logs?: PrintLog[]
}

export interface PrintLog {
  id: number
  code: string
  printed_at: string
  printed_by: string | null
}

export interface PartInstallation {
  id: number
  quantity: number
  installed_on: string
  installed_by: string
  notes: string | null
  part: { id: number, code: string, name: string, category: string } | null
  asset: { id: number, code: string, name: string, assigned_to: string | null, category: string }
}

export interface Subscription {
  id: number
  name: string
  vendor: string
  website_url: string | null
  usage_reason: string | null
  department: string
  billing_cycle: 'monthly' | 'yearly'
  cost_mode: 'fixed' | 'variable'
  currency: 'IDR' | 'USD'
  payment_method: 'cc' | 'va' | 'qris' | null
  amount: number
  estimated_amount?: number
  amount_idr: number
  monthly_cost: number
  yearly_cost: number
  started_on: string
  next_due_on: string
  status: string
  decision: string | null
  notes: string | null
  days_left: number | null
  payments?: SubscriptionPayment[]
}

export interface SubscriptionPayment {
  id: number
  paid_on: string
  currency?: 'IDR' | 'USD'
  payment_method?: 'cc' | 'va' | 'qris' | null
  amount: number
  period_start?: string | null
  period_end?: string | null
  notes: string | null
  invoice_original_name?: string | null
  has_invoice?: boolean
  subscription?: { id: number, name: string, status: string, vendor?: string, currency?: 'IDR' | 'USD' }
}

export interface ExchangeRate {
  base: string
  quote: string
  rate: number
  updated_at: string | null
  source: string
}

export interface Repair {
  id: number
  vendor: string
  started_on: string
  estimated_done_on: string | null
  warranty_covered: boolean
  cost: number
  status: string
  completed_on: string | null
  paid_on: string | null
  notes: string | null
  asset: { id: number, code: string, name: string, category: string, assigned_to: string | null, warranty_end: string | null, barcode?: string }
}

export interface Rental {
  id: number
  borrower: string
  department: string
  rented_on: string
  due_on: string
  returned_on: string | null
  condition_out: string
  condition_in: string | null
  notes: string | null
  status: string
  asset: { id: number, code: string, name: string, category: string, condition: string, barcode?: string }
}

export interface Handover {
  id: number
  employee_name: string
  department: string
  reason: string
  received_on: string
  notes: string | null
  returned_to_stock: boolean
  account_deactivated: boolean
  asset: { id: number, code: string, name: string, category: string, barcode?: string }
}

export interface TrashItem {
  id: number
  type: string
  label: string
  deleted_at: string
  expires_at: string
  images?: { id: number, name: string, url: string }[]
}

export interface TrashDetail extends TrashItem {
  image_kind: 'assets' | 'parts'
  image_owner_id: number | null
  fields: { label: string, value: string | number | null, mono?: boolean }[]
}
