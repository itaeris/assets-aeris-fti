export interface Activity {
  type: string
  text: string
  occurred_on: string
}

export interface AssetHolder {
  order: number
  name: string
  department: string | null
  assigned_on: string | null
  returned_on: string | null
  current: boolean
}

export interface Asset {
  id: number
  code: string
  barcode?: string
  name: string
  category: string
  brand: string
  company?: string
  company_name?: string
  specs?: string | null
  processor?: string | null
  processor_type?: string | null
  ram?: string | null
  storage?: string | null
  gpu?: string | null
  gpu_type?: string | null
  serial: string
  status: string
  placement?: string
  condition: string
  department: string
  assigned_to: string | null
  location: string
  purchase_date: string
  price: number | null
  warranty_end: string | null
  last_maintenance: string | null
  warranty_days: number | null
  next_maintenance: string | null
  maintenance_days: number | null
  book_value: number
  age_days: number
  activities?: Activity[]
  print_logs?: { id: number, code: string, printed_at: string, printed_by: string | null }[]
  holders?: AssetHolder[]
  images?: { id: number, name: string, url: string }[]
  assigned_parts?: {
    id: number
    code: string
    name: string
    serial: string | null
    barcode: string | null
    category: string
    spec: string | null
    quantity: number
    images?: { id: number, name: string, url: string }[]
  }[]
}

export interface AssetPayload {
  name: string
  category: string
  brand: string
  serial: string
  price: number
  status: string
  condition: string
  department: string
  assigned_to: string | null
  location: string
  purchase_date: string
  warranty_end: string | null
}

export interface Dashboard {
  generated_at: string
  kpis: {
    total: number
    value: number
    average: number
    in_use: number
    available: number
    repair: number
    broken: number
    attention: number
    recent: number
    disposed: number
    utilization: number
  }
  trend: { month: string, units: number, value: number }[]
  categories: { name: string, count: number }[]
  departments: { name: string, count: number }[]
  statuses: { name: string, count: number }[]
  warranties: { id: number, code: string, name: string, category: string, warranty_end: string, days: number }[]
  maintenance: { id: number, code: string, name: string, category: string, location: string, last_maintenance: string, next_maintenance: string, days_late: number }[]
  activities: { type: string, text: string, occurred_on: string, asset: { id: number, code: string, name: string, category: string } }[]
}

export interface Meta {
  categories: string[]
  statuses: string[]
  conditions: string[]
  departments: string[]
  locations: string[]
}

export interface Page<T> {
  data: T[]
  meta: {
    current_page: number
    last_page: number
    per_page: number
    total: number
    from: number | null
    to: number | null
  }
}
