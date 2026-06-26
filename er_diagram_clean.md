# Clean Black-and-White ER Diagram

```mermaid
graph TD
    %% Entities as rounded rectangles
    USERS([Users])
    CATTLE([Cattle])
    VACCINES([Vaccines])
    CATTLE_VACC([Cattle Vaccination])
    DIAGNOSIS_REQ([Diagnosis Requests])
    DIAGNOSIS([Diagnosis])
    TREATMENT([Treatment])
    SYMPTOMS([Symptoms])
    REQUEST_SYM([Request Symptoms])
    PAYMENTS([Payments])
    CATTLE_INS([Cattle Insurance])
    CIRCULARS([Circulars])
    DOCTORS([Doctors])
    FARMERS([Farmers])
    DOC_ASSIGN([Doctor Area Assignments])

    %% Relationship diamonds
    R_owns{"owns"}
    R_given{"given in"}
    R_request{"requests"}
    R_diagnoses{"diagnoses"}
    R_treats{"treats"}
    R_symptoms{"has symptoms"}
    R_pays{"pays"}
    R_insured{"insured by"}
    R_posts{"posts"}
    R_assigns{"assigned to"}
    R_userrole{"is role"}

    %% Attributes as ovals
    U1((user_id))
    U2((name))
    U3((email))
    U4((password))
    U5((phone))
    U6((role))
    U7((approval_status))
    U8((created_at))

    C1((cattle_id))
    C2((tag_number))
    C3((name))
    C4((breed))
    C5((gender))
    C6((dob))
    C7((weight_kg))
    C8((status))
    C9((created_at))

    V1((vaccine_id))
    V2((vaccine_name))
    V3((standard_price))
    V4((is_active))

    CV1((vaccination_id))
    CV2((vaccination_date))
    CV3((vaccine_price))

    DR1((request_id))
    DR2((severity))
    DR3((status))
    DR4((notes))
    DR5((vet_response))
    DR6((created_at))
    DR7((updated_at))

    D1((diagnosis_id))
    D2((disease_name))
    D3((diagnosis_date))
    D4((diagnosis_charges))

    T1((treatment_id))
    T2((medicine_name))
    T3((dosage))
    T4((duration))

    S1((symptom_id))
    S2((symptom_name))

    P1((payment_id))
    P2((amount))
    P3((payment_method))
    P4((currency))
    P5((status))
    P6((razorpay_order_id))
    P7((paid_at))

    I1((insurance_id))
    I2((policy_number))
    I3((provider_name))
    I4((insured_amount))
    I5((start_date))
    I6((end_date))
    I7((status))

    CR1((circular_id))
    CR2((title))
    CR3((message))

    DCT1((user_id))
    DCT2((clinic_name))

    F1((user_id))
    F2((farm_name))

    A1((assignment_id))
    A2((district))
    A3((taluk))

    %% Relationships
    USERS --- R_owns --- CATTLE
    CATTLE --- R_given --- CATTLE_VACC
    VACCINES --- R_given --- CATTLE_VACC
    USERS --- R_request --- DIAGNOSIS_REQ
    CATTLE --- R_request --- DIAGNOSIS_REQ
    USERS --- R_diagnoses --- DIAGNOSIS
    CATTLE --- R_diagnoses --- DIAGNOSIS
    DIAGNOSIS_REQ --- R_treats --- TREATMENT
    DIAGNOSIS_REQ --- R_symptoms --- REQUEST_SYM
    SYMPTOMS --- R_symptoms --- REQUEST_SYM
    DIAGNOSIS --- R_pays --- PAYMENTS
    USERS --- R_pays --- PAYMENTS
    CATTLE --- R_insured --- CATTLE_INS
    USERS --- R_posts --- CIRCULARS
    USERS --- R_assigns --- DOC_ASSIGN
    USERS --- R_userrole --- DOCTORS
    USERS --- R_userrole --- FARMERS

    %% Attributes to entities
    USERS --- U1
    USERS --- U2
    USERS --- U3
    USERS --- U4
    USERS --- U5
    USERS --- U6
    USERS --- U7
    USERS --- U8

    CATTLE --- C1
    CATTLE --- C2
    CATTLE --- C3
    CATTLE --- C4
    CATTLE --- C5
    CATTLE --- C6
    CATTLE --- C7
    CATTLE --- C8
    CATTLE --- C9

    VACCINES --- V1
    VACCINES --- V2
    VACCINES --- V3
    VACCINES --- V4

    CATTLE_VACC --- CV1
    CATTLE_VACC --- CV2
    CATTLE_VACC --- CV3

    DIAGNOSIS_REQ --- DR1
    DIAGNOSIS_REQ --- DR2
    DIAGNOSIS_REQ --- DR3
    DIAGNOSIS_REQ --- DR4
    DIAGNOSIS_REQ --- DR5
    DIAGNOSIS_REQ --- DR6
    DIAGNOSIS_REQ --- DR7

    DIAGNOSIS --- D1
    DIAGNOSIS --- D2
    DIAGNOSIS --- D3
    DIAGNOSIS --- D4

    TREATMENT --- T1
    TREATMENT --- T2
    TREATMENT --- T3
    TREATMENT --- T4

    SYMPTOMS --- S1
    SYMPTOMS --- S2

    PAYMENTS --- P1
    PAYMENTS --- P2
    PAYMENTS --- P3
    PAYMENTS --- P4
    PAYMENTS --- P5
    PAYMENTS --- P6
    PAYMENTS --- P7

    CATTLE_INS --- I1
    CATTLE_INS --- I2
    CATTLE_INS --- I3
    CATTLE_INS --- I4
    CATTLE_INS --- I5
    CATTLE_INS --- I6
    CATTLE_INS --- I7

    CIRCULARS --- CR1
    CIRCULARS --- CR2
    CIRCULARS --- CR3

    DOCTORS --- DCT1
    DOCTORS --- DCT2

    FARMERS --- F1
    FARMERS --- F2

    DOC_ASSIGN --- A1
    DOC_ASSIGN --- A2
    DOC_ASSIGN --- A3
```

> Open this file in Markdown Preview (`Ctrl+Shift+V`). If the diagram still does not appear, install a Mermaid preview extension such as `Markdown Preview Mermaid Support` or `Markdown Preview Enhanced`.
