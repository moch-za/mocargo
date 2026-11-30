# MoCargo Architecture & Entity Relationship Diagram

## Layered Architecture
```
Browser / API Client
   ↓
Routes + Middleware (auth, auth:sanctum, role:admin|operator)
   ↓
Controllers (Web & API) + ShipmentPolicy
   ↓
Service Layer (ShipmentService, TrackingService, EtaService, ExceptionService, ExternalApiService, AuditService, NotificationService)
   ↓
Eloquent Models & MySQL 8+
```

## Entity Relationship Diagram (ERD)
```mermaid
erDiagram
    users ||--o{ shipments : "owns (customer_id)"
    carriers ||--o{ shipments : "carries"
    locations ||--o{ shipments : "origin"
    locations ||--o{ shipments : "destination"
    shipments ||--o{ shipment_items : "contains"
    shipments ||--o{ tracking_events : "has history"
    shipments ||--o{ shipment_exceptions : "has exceptions"
    users ||--o{ notifications : "receives"
    users ||--o{ audit_logs : "performs"
```

## Key Design Decisions
1. **Append-Only Tracking Events**: `tracking_events` never overwrites previous milestones, preserving full auditability and chronological validation.
2. **Deterministic Delay Engine**: `EtaService` compares `actual_arrival_at ?? estimated_arrival_at` against `expected_arrival_at` using configurable `system_settings` thresholds.
3. **Server-Side Authorization**: `ShipmentPolicy` and `RoleMiddleware` ensure customers can never view or mutate another customer's shipments via Web or API.
