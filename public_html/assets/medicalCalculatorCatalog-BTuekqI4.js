function positiveFinite(value, label) {
  if (!Number.isFinite(value) || value <= 0) {
    throw new RangeError(`${label} must be a positive number.`);
  }
  return value;
}
function nonNegativeFinite(value, label) {
  if (!Number.isFinite(value) || value < 0) {
    throw new RangeError(`${label} must be a non-negative number.`);
  }
  return value;
}
function requireAdultAge(age) {
  if (!Number.isFinite(age) || age < 18 || age > 120) {
    throw new RangeError("Age must be between 18 and 120 years.");
  }
  return age;
}
function calculateBmi(weightKg, heightCm) {
  const weight = positiveFinite(weightKg, "Weight");
  const heightM = positiveFinite(heightCm, "Height") / 100;
  return weight / (heightM * heightM);
}
function calculateHealthyWeightRange(heightCm) {
  const heightM = positiveFinite(heightCm, "Height") / 100;
  const heightSquared = heightM * heightM;
  return {
    minimumKg: 18.5 * heightSquared,
    maximumKg: 24.9 * heightSquared
  };
}
function classifyAdultBmi(bmi) {
  nonNegativeFinite(bmi, "BMI");
  if (bmi < 18.5) return "Below the healthy-weight range";
  if (bmi < 25) return "Healthy-weight range";
  if (bmi < 30) return "Overweight range";
  return "Obesity range";
}
function classifyBloodPressure(systolicMmHg, diastolicMmHg) {
  const systolic = positiveFinite(systolicMmHg, "Systolic pressure");
  const diastolic = positiveFinite(diastolicMmHg, "Diastolic pressure");
  if (systolic <= diastolic) {
    throw new RangeError(
      "Systolic pressure must be greater than diastolic pressure."
    );
  }
  if (systolic > 180 || diastolic > 120) {
    return "Hypertensive crisis range";
  }
  if (systolic >= 140 || diastolic >= 90) {
    return "Stage 2 hypertension range";
  }
  if (systolic >= 130 || diastolic >= 80) {
    return "Stage 1 hypertension range";
  }
  if (systolic >= 120) return "Elevated range";
  return "Normal range";
}
function convertBloodGlucose(value, from) {
  const glucose = positiveFinite(value, "Blood glucose");
  return from === "mg/dL" ? glucose / 18.0182 : glucose * 18.0182;
}
function calculateEstimatedAverageGlucose(hba1cPercent) {
  const hba1c = positiveFinite(hba1cPercent, "HbA1c");
  const mgDl = 28.7 * hba1c - 46.7;
  if (!Number.isFinite(mgDl) || mgDl <= 0) {
    throw new RangeError(
      "HbA1c is outside the usable range for this equation."
    );
  }
  return { mgDl, mmolL: mgDl / 18.0182 };
}
function calculatePregnancyDueDate(lastMenstrualPeriod) {
  const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(lastMenstrualPeriod);
  if (!match) throw new RangeError("Enter a valid last menstrual period date.");
  const [, yearText, monthText, dayText] = match;
  const date = /* @__PURE__ */ new Date(0);
  date.setUTCHours(0, 0, 0, 0);
  date.setUTCFullYear(Number(yearText), Number(monthText) - 1, Number(dayText));
  if (date.getUTCFullYear() !== Number(yearText) || date.getUTCMonth() !== Number(monthText) - 1 || date.getUTCDate() !== Number(dayText)) {
    throw new RangeError("Enter a valid last menstrual period date.");
  }
  date.setUTCDate(date.getUTCDate() + 280);
  return date.toISOString().slice(0, 10);
}
function parseDateOnly(value, label) {
  const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value);
  const message = label === "date of birth" ? "Enter a valid date of birth." : `Enter a valid ${label}.`;
  if (!match) throw new RangeError(message);
  const [, yearText, monthText, dayText] = match;
  const year = Number(yearText);
  const month = Number(monthText) - 1;
  const day = Number(dayText);
  const date = /* @__PURE__ */ new Date(0);
  date.setUTCHours(0, 0, 0, 0);
  date.setUTCFullYear(year, month, day);
  if (year < 1 || date.getUTCFullYear() !== year || date.getUTCMonth() !== month || date.getUTCDate() !== day) {
    throw new RangeError(message);
  }
  return date;
}
function addCalendarMonths(date, count) {
  const totalMonths = date.getUTCFullYear() * 12 + date.getUTCMonth() + count;
  const year = Math.floor(totalMonths / 12);
  const month = totalMonths - year * 12;
  const endOfMonth = /* @__PURE__ */ new Date(0);
  endOfMonth.setUTCHours(0, 0, 0, 0);
  endOfMonth.setUTCFullYear(year, month + 1, 0);
  const lastDayOfMonth = endOfMonth.getUTCDate();
  const result = /* @__PURE__ */ new Date(0);
  result.setUTCHours(0, 0, 0, 0);
  result.setUTCFullYear(
    year,
    month,
    Math.min(date.getUTCDate(), lastDayOfMonth)
  );
  return result;
}
function calculateAge(dateOfBirth, asOfDate) {
  const birthDate = parseDateOnly(dateOfBirth, "date of birth");
  const now = /* @__PURE__ */ new Date();
  const currentDate = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, "0")}-${String(now.getDate()).padStart(2, "0")}`;
  const today = parseDateOnly(currentDate, "current date");
  if (birthDate > today) {
    throw new RangeError("Date of birth cannot be in the future.");
  }
  let years = today.getUTCFullYear() - birthDate.getUTCFullYear();
  let yearAnchor = addCalendarMonths(birthDate, years * 12);
  if (yearAnchor > today) {
    years -= 1;
    yearAnchor = addCalendarMonths(birthDate, years * 12);
  }
  let months = (today.getUTCFullYear() - yearAnchor.getUTCFullYear()) * 12 + today.getUTCMonth() - yearAnchor.getUTCMonth();
  let monthAnchor = addCalendarMonths(yearAnchor, months);
  if (monthAnchor > today) {
    months -= 1;
    monthAnchor = addCalendarMonths(yearAnchor, months);
  }
  const days = (today.getTime() - monthAnchor.getTime()) / 864e5;
  return { years, months, days };
}
function calculateBmr(weightKg, heightCm, ageYears, sex) {
  const weight = positiveFinite(weightKg, "Weight");
  const height = positiveFinite(heightCm, "Height");
  const age = requireAdultAge(ageYears);
  return 10 * weight + 6.25 * height - 5 * age + (sex === "male" ? 5 : -161);
}
function calculateIdealBodyWeight(heightCm, sex) {
  const heightInches = positiveFinite(heightCm, "Height") / 2.54;
  const baseWeight = sex === "male" ? 50 : 45.5;
  return baseWeight + 2.3 * (heightInches - 60);
}
function calculateBsa(weightKg, heightCm) {
  const weight = positiveFinite(weightKg, "Weight");
  const height = positiveFinite(heightCm, "Height");
  return Math.sqrt(height * weight / 3600);
}
function calculateCalorieRequirement(weightKg, heightCm, ageYears, sex, activityFactor) {
  const factor = positiveFinite(activityFactor, "Activity factor");
  return calculateBmr(weightKg, heightCm, ageYears, sex) * factor;
}
function calculateCreatinineClearance(ageYears, weightKg, creatinineMgDl, sex) {
  const age = requireAdultAge(ageYears);
  const weight = positiveFinite(weightKg, "Weight");
  const creatinine = positiveFinite(creatinineMgDl, "Serum creatinine");
  const clearance = (140 - age) * weight / (72 * creatinine);
  return sex === "female" ? clearance * 0.85 : clearance;
}
function calculateEgfr2021(creatinineMgDl, ageYears, sex) {
  const creatinine = positiveFinite(creatinineMgDl, "Serum creatinine");
  const age = requireAdultAge(ageYears);
  const kappa = sex === "female" ? 0.7 : 0.9;
  const alpha = sex === "female" ? -0.241 : -0.302;
  const sexFactor = sex === "female" ? 1.012 : 1;
  return 142 * Math.min(creatinine / kappa, 1) ** alpha * Math.max(creatinine / kappa, 1) ** -1.2 * 0.9938 ** age * sexFactor;
}
function calculateCorrectedCalcium(calciumMgDl, albuminGDl) {
  const calcium = positiveFinite(calciumMgDl, "Total calcium");
  const albumin = nonNegativeFinite(albuminGDl, "Albumin");
  return calcium + 0.8 * (4 - albumin);
}
function calculateAnionGap(sodiumMmolL, chlorideMmolL, bicarbonateMmolL) {
  const sodium = positiveFinite(sodiumMmolL, "Sodium");
  const chloride = positiveFinite(chlorideMmolL, "Chloride");
  const bicarbonate = positiveFinite(bicarbonateMmolL, "Bicarbonate");
  return sodium - chloride - bicarbonate;
}
function calculateMap(systolicMmHg, diastolicMmHg) {
  const systolic = positiveFinite(systolicMmHg, "Systolic pressure");
  const diastolic = positiveFinite(diastolicMmHg, "Diastolic pressure");
  if (systolic <= diastolic) {
    throw new RangeError(
      "Systolic pressure must be greater than diastolic pressure."
    );
  }
  return (systolic + 2 * diastolic) / 3;
}
function calculateCurb65(input) {
  const urea = nonNegativeFinite(input.ureaMmolL, "Urea");
  const respiratoryRate = nonNegativeFinite(
    input.respiratoryRate,
    "Respiratory rate"
  );
  const systolic = positiveFinite(input.systolicMmHg, "Systolic pressure");
  const diastolic = positiveFinite(input.diastolicMmHg, "Diastolic pressure");
  const age = nonNegativeFinite(input.ageYears, "Age");
  if (systolic <= diastolic) {
    throw new RangeError(
      "Systolic pressure must be greater than diastolic pressure."
    );
  }
  return Number(input.confusion) + Number(urea > 7) + Number(respiratoryRate >= 30) + Number(systolic < 90 || diastolic <= 60) + Number(age >= 65);
}
function calculateGlasgowComaScale(eye, verbal, motor) {
  const components = [
    { value: eye, min: 1, max: 4, label: "Eye response" },
    { value: verbal, min: 1, max: 5, label: "Verbal response" },
    { value: motor, min: 1, max: 6, label: "Motor response" }
  ];
  for (const component of components) {
    if (!Number.isInteger(component.value) || component.value < component.min || component.value > component.max) {
      throw new RangeError(
        `${component.label} must be an integer from ${component.min} to ${component.max}.`
      );
    }
  }
  return eye + verbal + motor;
}
function scoreNews2OxygenSaturation(saturation, scale) {
  if (scale === 1) {
    if (saturation <= 91) return 3;
    if (saturation <= 93) return 2;
    if (saturation <= 95) return 1;
    return 0;
  }
  if (saturation <= 83) return 3;
  if (saturation <= 85) return 2;
  if (saturation <= 87) return 1;
  if (saturation <= 92) return 0;
  if (saturation <= 94) return 1;
  if (saturation <= 96) return 2;
  return 3;
}
function calculateNews2(input) {
  const respiratoryRate = positiveFinite(
    input.respiratoryRate,
    "Respiratory rate"
  );
  const oxygenSaturation = positiveFinite(
    input.oxygenSaturation,
    "Oxygen saturation"
  );
  const systolic = positiveFinite(input.systolicMmHg, "Systolic pressure");
  const pulse = positiveFinite(input.pulseBpm, "Pulse");
  const temperature = positiveFinite(input.temperatureC, "Temperature");
  if (!Number.isInteger(respiratoryRate) || !Number.isInteger(pulse)) {
    throw new RangeError("Respiratory rate and pulse must be whole numbers.");
  }
  if (oxygenSaturation > 100) {
    throw new RangeError("Oxygen saturation cannot exceed 100%.");
  }
  if (![1, 2].includes(input.oxygenScale)) {
    throw new RangeError("Choose a valid oxygen saturation scale.");
  }
  if (!["alert", "confusion", "voice", "pain", "unresponsive"].includes(
    input.consciousness
  )) {
    throw new RangeError("Choose a valid consciousness response.");
  }
  const components = {
    respiratoryRate: respiratoryRate <= 8 ? 3 : respiratoryRate <= 11 ? 1 : respiratoryRate <= 20 ? 0 : respiratoryRate <= 24 ? 2 : 3,
    oxygenSaturation: scoreNews2OxygenSaturation(
      oxygenSaturation,
      input.oxygenScale
    ),
    supplementalOxygen: input.supplementalOxygen ? 2 : 0,
    systolicBloodPressure: systolic <= 90 ? 3 : systolic <= 100 ? 2 : systolic <= 110 ? 1 : systolic <= 219 ? 0 : 3,
    pulse: pulse <= 40 ? 3 : pulse <= 50 ? 1 : pulse <= 90 ? 0 : pulse <= 110 ? 1 : pulse <= 130 ? 2 : 3,
    consciousness: input.consciousness === "alert" ? 0 : 3,
    temperature: temperature <= 35 ? 3 : temperature <= 36 ? 1 : temperature <= 38 ? 0 : temperature <= 39 ? 1 : 2
  };
  const total = Object.values(components).reduce(
    (sum, componentScore) => sum + componentScore,
    0
  );
  return {
    total,
    risk: total >= 7 ? "high" : total >= 5 ? "medium" : "low",
    hasSingleParameterScoreThree: Object.values(components).some(
      (componentScore) => componentScore === 3
    ),
    components
  };
}
function calculateQsofa(input) {
  const respiratoryRate = nonNegativeFinite(
    input.respiratoryRate,
    "Respiratory rate"
  );
  const systolic = positiveFinite(input.systolicMmHg, "Systolic pressure");
  return Number(respiratoryRate >= 22) + Number(systolic <= 100) + Number(input.alteredMentalStatus);
}
const REVIEW_DATE = "2026-11-29";
const medical = (id, title, description, formula, warning, fields, sources, calculate, validate) => ({
  id,
  title,
  category: "Patient Calculators",
  description,
  formula,
  formulaVersion: REVIEW_DATE,
  warning,
  sources,
  lastReviewed: REVIEW_DATE,
  fields,
  calculate,
  validate
});
const clinical = (id, title, description, formula, fields, sources, calculate, validate) => ({
  ...medical(
    id,
    title,
    description,
    formula,
    "Clinical decision support only. A qualified clinician must review the inputs and result; this tool does not diagnose or prescribe.",
    fields,
    sources,
    calculate,
    validate
  ),
  category: "Clinical Calculators"
});
const numberField = (key, label, unit, options = {}) => ({
  key,
  label,
  type: "number",
  unit,
  step: 0.1,
  ...options
});
const selectField = (key, label, options) => ({ key, label, type: "select", options });
const parseNumber = (values, key) => Number(values[key]);
const requiredChoice = (values, key) => values[key] === "true";
const adultSex = (value) => value;
const pressureValidation = (values) => parseNumber(values, "systolic") <= parseNumber(values, "diastolic") ? "Systolic pressure must be greater than diastolic pressure." : null;
const maleFemaleOptions = [
  { value: "male", label: "Male" },
  { value: "female", label: "Female" }
];
const yesNoOptions = [
  { value: "false", label: "No" },
  { value: "true", label: "Yes" }
];
const bmiSource = {
  label: "CDC Adult BMI Calculator and BMI information",
  url: "https://www.cdc.gov/bmi/adult-calculator/index.html"
};
const phaseOne = [
  medical(
    "bmi-healthy-weight",
    "BMI and Healthy Weight",
    "Adult screening estimate with a weight interval corresponding to BMI 18.5–24.9.",
    "BMI = weight (kg) / height (m)²; weight interval = BMI × height (m)²",
    "For adults age 20 and older. BMI is a screening measure, not a diagnosis; categories and risk thresholds may differ by population.",
    [
      numberField("weight", "Weight", "kg", { min: 0, minExclusive: true }),
      numberField("height", "Height", "cm", { min: 0, minExclusive: true }),
      numberField("age", "Age", "years", {
        min: 20,
        max: 120,
        integer: true,
        step: 1
      })
    ],
    [
      bmiSource,
      {
        label: "WHO Expert Consultation: BMI in Asian populations",
        url: "https://iris.who.int/handle/10665/43130"
      }
    ],
    (values) => {
      const weight = parseNumber(values, "weight");
      const height = parseNumber(values, "height");
      const bmi = calculateBmi(weight, height);
      const range = calculateHealthyWeightRange(height);
      return {
        value: bmi.toFixed(1),
        unit: "kg/m²",
        interpretation: classifyAdultBmi(bmi),
        details: [
          `Estimated healthy-weight range: ${range.minimumKg.toFixed(1)}–${range.maximumKg.toFixed(1)} kg`
        ]
      };
    }
  ),
  medical(
    "blood-pressure",
    "Blood Pressure",
    "Classifies one adult blood-pressure reading using the cited AHA categories.",
    "Category uses the higher of systolic and diastolic criteria",
    "For adults only. A single reading cannot diagnose hypertension. Repeat correctly measured readings and clinician assessment are needed. A severely elevated reading with concerning symptoms needs urgent medical assessment.",
    [
      numberField("systolic", "Systolic pressure", "mmHg", {
        min: 0,
        minExclusive: true
      }),
      numberField("diastolic", "Diastolic pressure", "mmHg", {
        min: 0,
        minExclusive: true
      })
    ],
    [
      {
        label: "American Heart Association: Understanding Blood Pressure Readings",
        url: "https://www.heart.org/en/health-topics/high-blood-pressure/understanding-blood-pressure-readings"
      }
    ],
    (values) => {
      const systolic = parseNumber(values, "systolic");
      const diastolic = parseNumber(values, "diastolic");
      return {
        value: classifyBloodPressure(systolic, diastolic),
        interpretation: "Screening information only; confirm with a healthcare professional."
      };
    },
    pressureValidation
  ),
  medical(
    "glucose-converter",
    "Blood Sugar Converter",
    "Converts a glucose value between mg/dL and mmol/L.",
    "mg/dL ÷ 18.0182 = mmol/L; mmol/L × 18.0182 = mg/dL",
    "Unit conversion only. It does not interpret a glucose result or diagnose a condition.",
    [
      numberField("value", "Blood glucose", "", { min: 0, minExclusive: true }),
      selectField("unit", "Input unit", [
        { value: "mg/dL", label: "mg/dL" },
        { value: "mmol/L", label: "mmol/L" }
      ])
    ],
    [
      {
        label: "NGSP: Convert between glucose units and eAG",
        url: "https://ngsp.org/convert1.asp"
      }
    ],
    (values) => {
      const unit = values.unit;
      const converted = convertBloodGlucose(parseNumber(values, "value"), unit);
      return {
        value: converted.toFixed(2),
        unit: unit === "mg/dL" ? "mmol/L" : "mg/dL"
      };
    }
  ),
  medical(
    "hba1c-eag",
    "HbA1c / Estimated Average Glucose",
    "Estimates average glucose from HbA1c using the ADAG relationship.",
    "eAG (mg/dL) = 28.7 × HbA1c (%) − 46.7",
    "An estimate of average glucose, not a diagnostic conversion for an individual. The relationship varies between people and should not replace laboratory interpretation.",
    [numberField("hba1c", "HbA1c", "%", { min: 0, minExclusive: true, max: 20 })],
    [
      {
        label: "NGSP: Convert between NGSP, IFCC and eAG",
        url: "https://ngsp.org/convert1.asp"
      }
    ],
    (values) => {
      const result = calculateEstimatedAverageGlucose(
        parseNumber(values, "hba1c")
      );
      return {
        value: result.mgDl.toFixed(1),
        unit: "mg/dL",
        details: [
          `Estimated average glucose: ${result.mmolL.toFixed(1)} mmol/L`
        ]
      };
    }
  ),
  medical(
    "pregnancy-due-date",
    "Pregnancy Due Date",
    "Estimates a due date from the first day of the last menstrual period.",
    "Last menstrual period + 280 days (40 weeks)",
    "Assumes a regular 28-day cycle. Ultrasound and the clinician’s best obstetric estimate may revise dating; this is not a confirmation of pregnancy or gestational age.",
    [{ key: "lmp", label: "First day of last menstrual period", type: "date" }],
    [
      {
        label: "ACOG Committee Opinion 700: Methods for Estimating the Due Date",
        url: "https://www.acog.org/clinical/guidance/committee-opinion/2017/05/methods-for-estimating-the-due-date"
      }
    ],
    (values) => ({
      value: calculatePregnancyDueDate(values.lmp),
      interpretation: "Estimated date only; confirm dating with a clinician."
    }),
    (values) => {
      const lmp = /* @__PURE__ */ new Date(`${values.lmp}T00:00:00`);
      if (!Number.isFinite(lmp.getTime()))
        return "Enter a valid last menstrual period date.";
      const today = /* @__PURE__ */ new Date();
      today.setHours(23, 59, 59, 999);
      return lmp > today ? "The date cannot be in the future." : null;
    }
  ),
  medical(
    "bsa",
    "Body Surface Area (BSA)",
    "Estimates body surface area using the Mosteller equation.",
    "BSA (m²) = √[height (cm) × weight (kg) ÷ 3600]",
    "An estimate only. Medication dosing must follow the relevant protocol and clinician review.",
    [
      numberField("weight", "Weight", "kg", { min: 0, minExclusive: true }),
      numberField("height", "Height", "cm", { min: 0, minExclusive: true })
    ],
    [
      {
        label: "Mosteller RD. Simplified Calculation of Body-Surface Area. NEJM (1987)",
        url: "https://doi.org/10.1056/NEJM198710223171717"
      }
    ],
    (values) => ({
      value: calculateBsa(
        parseNumber(values, "weight"),
        parseNumber(values, "height")
      ).toFixed(2),
      unit: "m²"
    })
  ),
  medical(
    "age-calculator",
    "Age Calculator",
    "Calculates age in completed calendar years, months, and days.",
    "Calendar date difference from date of birth to today",
    "An age estimate based on calendar dates. Check the entered date of birth before relying on the result.",
    [{ key: "dob", label: "Date of Birth", type: "date" }],
    [
      {
        label: "ISO 8601: Date and time format",
        url: "https://www.iso.org/iso-8601-date-and-time-format.html"
      }
    ],
    (values) => {
      const age = calculateAge(values.dob);
      const years = `${age.years} year${age.years === 1 ? "" : "s"}`;
      const months = `${age.months} month${age.months === 1 ? "" : "s"}`;
      const days = `${age.days} day${age.days === 1 ? "" : "s"}`;
      return { value: `Age: ${years}, ${months}, ${days}.` };
    },
    (values) => {
      try {
        calculateAge(values.dob);
        return null;
      } catch (error) {
        return error instanceof RangeError ? error.message : null;
      }
    }
  )
];
const phaseTwo = [
  clinical(
    "egfr-2021",
    "eGFR (CKD-EPI 2021)",
    "Estimates GFR from serum creatinine using the 2021 race-free CKD-EPI equation.",
    "142 × min(SCr/κ,1)^α × max(SCr/κ,1)^−1.200 × 0.9938^Age × 1.012 [if female]",
    [
      numberField("creatinine", "Serum creatinine", "mg/dL", {
        min: 0,
        minExclusive: true
      }),
      numberField("age", "Age", "years", {
        min: 18,
        max: 120,
        integer: true,
        step: 1
      }),
      selectField("sex", "Sex used by equation", maleFemaleOptions)
    ],
    [
      {
        label: "Inker et al. New Creatinine- and Cystatin C–Based Equations to Estimate GFR. NEJM (2021)",
        url: "https://doi.org/10.1056/NEJMoa2102953"
      }
    ],
    (values) => ({
      value: calculateEgfr2021(
        parseNumber(values, "creatinine"),
        parseNumber(values, "age"),
        adultSex(values.sex)
      ).toFixed(1),
      unit: "mL/min/1.73 m²",
      interpretation: "An estimate, not a CKD diagnosis. Requires clinical context and persistent findings; not intended for acute kidney injury or pregnancy."
    })
  ),
  clinical(
    "creatinine-clearance",
    "Creatinine Clearance",
    "Estimates creatinine clearance using Cockcroft–Gault.",
    "[(140 − age) × weight (kg)] ÷ [72 × SCr (mg/dL)]; multiply by 0.85 [if female]",
    [
      numberField("age", "Age", "years", {
        min: 18,
        max: 120,
        integer: true,
        step: 1
      }),
      numberField("weight", "Weight entered", "kg", {
        min: 0,
        minExclusive: true
      }),
      numberField("creatinine", "Serum creatinine", "mg/dL", {
        min: 0,
        minExclusive: true
      }),
      selectField("sex", "Sex used by equation", maleFemaleOptions)
    ],
    [
      {
        label: "Cockcroft DW, Gault MH. Prediction of creatinine clearance from serum creatinine (1976)",
        url: "https://pubmed.ncbi.nlm.nih.gov/1244564/"
      }
    ],
    (values) => ({
      value: calculateCreatinineClearance(
        parseNumber(values, "age"),
        parseNumber(values, "weight"),
        parseNumber(values, "creatinine"),
        adultSex(values.sex)
      ).toFixed(1),
      unit: "mL/min",
      interpretation: "Not interchangeable with eGFR. Weight choice, body composition, and changing kidney function affect the estimate; do not use alone for dosing."
    })
  ),
  clinical(
    "curb-65",
    "CURB-65",
    "Scores five clinical features used in community-acquired pneumonia severity assessment.",
    "Confusion + urea >7 mmol/L + RR ≥30/min + SBP <90 or DBP ≤60 mmHg + age ≥65",
    [
      selectField("confusion", "New confusion", yesNoOptions),
      numberField("urea", "Urea", "mmol/L", { min: 0 }),
      numberField("respiratoryRate", "Respiratory rate", "breaths/min", {
        min: 0,
        minExclusive: true,
        integer: true,
        step: 1
      }),
      numberField("systolic", "Systolic pressure", "mmHg", {
        min: 0,
        minExclusive: true
      }),
      numberField("diastolic", "Diastolic pressure", "mmHg", {
        min: 0,
        minExclusive: true
      }),
      numberField("age", "Age", "years", { min: 0, integer: true, step: 1 })
    ],
    [
      {
        label: "Lim et al. Defining community acquired pneumonia severity on presentation. Thorax (2003)",
        url: "https://doi.org/10.1136/thorax.58.5.377"
      }
    ],
    (values) => ({
      value: String(
        calculateCurb65({
          confusion: requiredChoice(values, "confusion"),
          ureaMmolL: parseNumber(values, "urea"),
          respiratoryRate: parseNumber(values, "respiratoryRate"),
          systolicMmHg: parseNumber(values, "systolic"),
          diastolicMmHg: parseNumber(values, "diastolic"),
          ageYears: parseNumber(values, "age")
        })
      ),
      unit: "points (0–5)",
      interpretation: "Higher scores are associated with greater pneumonia severity; the score alone must not determine care setting or treatment."
    }),
    pressureValidation
  ),
  clinical(
    "gcs",
    "Glasgow Coma Scale (GCS)",
    "Totals eye, verbal, and motor response scores using the adult GCS.",
    "Eye response (1–4) + verbal response (1–5) + motor response (1–6)",
    [
      selectField("eye", "Eye response", [
        { value: "4", label: "Spontaneous — 4" },
        { value: "3", label: "To sound — 3" },
        { value: "2", label: "To pressure — 2" },
        { value: "1", label: "None — 1" }
      ]),
      selectField("verbal", "Verbal response", [
        { value: "5", label: "Orientated — 5" },
        { value: "4", label: "Confused — 4" },
        { value: "3", label: "Words — 3" },
        { value: "2", label: "Sounds — 2" },
        { value: "1", label: "None — 1" }
      ]),
      selectField("motor", "Motor response", [
        { value: "6", label: "Obeys commands — 6" },
        { value: "5", label: "Localising — 5" },
        { value: "4", label: "Normal flexion — 4" },
        { value: "3", label: "Abnormal flexion — 3" },
        { value: "2", label: "Extension — 2" },
        { value: "1", label: "None — 1" }
      ])
    ],
    [
      {
        label: "Glasgow Coma Scale: official assessment and recording guidance",
        url: "https://www.glasgowcomascale.org/"
      }
    ],
    (values) => ({
      value: String(
        calculateGlasgowComaScale(
          parseNumber(values, "eye"),
          parseNumber(values, "verbal"),
          parseNumber(values, "motor")
        )
      ),
      unit: "of 15",
      details: [
        `Eye ${values.eye} + verbal ${values.verbal} + motor ${values.motor}`
      ],
      interpretation: "Record and interpret each component, not only the total. Use clinical context; do not infer an untestable response as a score."
    })
  ),
  clinical(
    "news2",
    "NEWS2",
    "Scores the seven observations in the Royal College of Physicians NEWS2 chart.",
    "Aggregate score of respiratory rate, oxygen saturation, supplemental oxygen, systolic BP, pulse, consciousness, and temperature",
    [
      numberField("respiratoryRate", "Respiratory rate", "breaths/min", {
        min: 0,
        minExclusive: true,
        integer: true,
        step: 1
      }),
      numberField("oxygenSaturation", "Oxygen saturation", "%", {
        min: 0,
        minExclusive: true,
        max: 100,
        step: 1
      }),
      selectField("oxygenScale", "Oxygen saturation scale", [
        { value: "1", label: "Scale 1" },
        { value: "2", label: "Scale 2 — clinician-selected" }
      ]),
      selectField("supplementalOxygen", "Supplemental oxygen", yesNoOptions),
      numberField("systolic", "Systolic pressure", "mmHg", {
        min: 0,
        minExclusive: true
      }),
      numberField("pulse", "Pulse", "beats/min", {
        min: 0,
        minExclusive: true,
        integer: true,
        step: 1
      }),
      numberField("temperature", "Temperature", "°C", {
        min: 0,
        minExclusive: true
      }),
      selectField("consciousness", "Consciousness / new confusion", [
        { value: "alert", label: "Alert" },
        { value: "confusion", label: "New confusion" },
        { value: "voice", label: "Responds to voice" },
        { value: "pain", label: "Responds to pain" },
        { value: "unresponsive", label: "Unresponsive" }
      ])
    ],
    [
      {
        label: "Royal College of Physicians: National Early Warning Score (NEWS) 2",
        url: "https://www.rcp.ac.uk/resources/national-early-warning-score-news-2/"
      }
    ],
    (values) => {
      const result = calculateNews2({
        respiratoryRate: parseNumber(values, "respiratoryRate"),
        oxygenSaturation: parseNumber(values, "oxygenSaturation"),
        oxygenScale: parseNumber(values, "oxygenScale"),
        supplementalOxygen: requiredChoice(values, "supplementalOxygen"),
        systolicMmHg: parseNumber(values, "systolic"),
        pulseBpm: parseNumber(values, "pulse"),
        temperatureC: parseNumber(values, "temperature"),
        consciousness: values.consciousness
      });
      return {
        value: String(result.total),
        unit: "points",
        interpretation: result.total >= 7 ? "High score: emergency clinical response is indicated by the NEWS2 chart." : result.total >= 5 ? "Medium score: urgent clinical response is indicated by the NEWS2 chart." : result.hasSingleParameterScoreThree ? "A single parameter score of 3 requires an urgent clinical response under NEWS2." : "Low aggregate score; continue clinical assessment and observation as indicated.",
        details: Object.entries(result.components).map(
          ([name, score]) => `${name}: ${score}`
        )
      };
    }
  ),
  clinical(
    "qsofa",
    "qSOFA",
    "Scores three bedside features in patients with suspected infection.",
    "Respiratory rate ≥22/min + systolic BP ≤100 mmHg + altered mentation",
    [
      numberField("respiratoryRate", "Respiratory rate", "breaths/min", {
        min: 0,
        minExclusive: true,
        integer: true,
        step: 1
      }),
      numberField("systolic", "Systolic pressure", "mmHg", {
        min: 0,
        minExclusive: true
      }),
      selectField("alteredMentalStatus", "Altered mentation", yesNoOptions)
    ],
    [
      {
        label: "Singer et al. The Third International Consensus Definitions for Sepsis and Septic Shock (Sepsis-3). JAMA (2016)",
        url: "https://doi.org/10.1001/jama.2016.0287"
      }
    ],
    (values) => {
      const score = calculateQsofa({
        respiratoryRate: parseNumber(values, "respiratoryRate"),
        systolicMmHg: parseNumber(values, "systolic"),
        alteredMentalStatus: requiredChoice(values, "alteredMentalStatus")
      });
      return {
        value: String(score),
        unit: "points (0–3)",
        interpretation: score >= 2 ? "A score of 2 or more is associated with increased risk; it does not diagnose sepsis." : "A low score does not rule out sepsis; do not use qSOFA as the sole screening tool."
      };
    }
  ),
  clinical(
    "corrected-calcium",
    "Corrected Calcium",
    "Estimates albumin-adjusted total calcium using a commonly cited correction.",
    "Corrected calcium (mg/dL) = total calcium + 0.8 × (4 − albumin [g/dL])",
    [
      numberField("calcium", "Total calcium", "mg/dL", {
        min: 0,
        minExclusive: true
      }),
      numberField("albumin", "Albumin", "g/dL", { min: 0, minExclusive: true })
    ],
    [
      {
        label: "Payne et al. Interpretation of serum calcium in patients with abnormal serum proteins. BMJ (1973)",
        url: "https://doi.org/10.1136/bmj.4.5893.643"
      }
    ],
    (values) => ({
      value: calculateCorrectedCalcium(
        parseNumber(values, "calcium"),
        parseNumber(values, "albumin")
      ).toFixed(2),
      unit: "mg/dL",
      interpretation: "Albumin-correction equations may be inaccurate, especially in critical illness or kidney disease. Consider measured ionized calcium and local laboratory guidance."
    })
  ),
  clinical(
    "anion-gap",
    "Anion Gap",
    "Calculates the anion gap without potassium.",
    "Anion gap = sodium − (chloride + bicarbonate)",
    [
      numberField("sodium", "Sodium", "mmol/L", { min: 0, minExclusive: true }),
      numberField("chloride", "Chloride", "mmol/L", {
        min: 0,
        minExclusive: true
      }),
      numberField("bicarbonate", "Bicarbonate", "mmol/L", {
        min: 0,
        minExclusive: true
      })
    ],
    [
      {
        label: "Kraut JA, Madias NE. Serum Anion Gap: Its Uses and Limitations in Clinical Medicine. CJASN (2007)",
        url: "https://doi.org/10.2215/CJN.03020906"
      }
    ],
    (values) => ({
      value: calculateAnionGap(
        parseNumber(values, "sodium"),
        parseNumber(values, "chloride"),
        parseNumber(values, "bicarbonate")
      ).toFixed(1),
      unit: "mmol/L",
      interpretation: "Compare with the local laboratory reference interval; albumin and laboratory methods affect interpretation."
    })
  )
];
const additionalTools = [
  {
    ...medical(
      "bmr",
      "Basal Metabolic Rate",
      "Estimates resting energy expenditure using Mifflin–St Jeor.",
      "10 × weight + 6.25 × height − 5 × age + 5 (male) or −161 (female)",
      "Adult estimate only. It is not a measured metabolic rate or a dietary prescription.",
      [
        numberField("weight", "Weight", "kg", { min: 0, minExclusive: true }),
        numberField("height", "Height", "cm", { min: 0, minExclusive: true }),
        numberField("age", "Age", "years", {
          min: 18,
          max: 120,
          integer: true,
          step: 1
        }),
        selectField("sex", "Sex used by equation", maleFemaleOptions)
      ],
      [
        {
          label: "Mifflin et al. A new predictive equation for resting energy expenditure. AJCN (1990)",
          url: "https://doi.org/10.1093/ajcn/51.2.241"
        }
      ],
      (values) => ({
        value: calculateBmr(
          parseNumber(values, "weight"),
          parseNumber(values, "height"),
          parseNumber(values, "age"),
          adultSex(values.sex)
        ).toFixed(0),
        unit: "kcal/day"
      })
    ),
    category: "Additional Health Tools"
  },
  {
    ...medical(
      "ideal-body-weight",
      "Ideal Body Weight",
      "Estimates ideal body weight using the Devine equation.",
      "50 kg (male) or 45.5 kg (female) + 2.3 kg per inch over 5 ft",
      "A historical population estimate, not an individualized health target or dosing instruction.",
      [
        numberField("height", "Height", "cm", { min: 0, minExclusive: true }),
        selectField("sex", "Sex used by equation", maleFemaleOptions)
      ],
      [
        {
          label: "Devine BJ. Gentamicin therapy. Drug Intelligence & Clinical Pharmacy (1974)",
          url: "https://doi.org/10.1177/106002807400800302"
        }
      ],
      (values) => ({
        value: calculateIdealBodyWeight(
          parseNumber(values, "height"),
          adultSex(values.sex)
        ).toFixed(1),
        unit: "kg"
      }),
      (values) => {
        const heightCm = parseNumber(values, "height");
        return heightCm < 152.4 ? "The Devine equation is only supported for heights of 152.4 cm (5 ft) or more." : null;
      }
    ),
    category: "Additional Health Tools"
  },
  {
    ...medical(
      "calorie-estimate",
      "Daily Calorie Estimate",
      "Estimates daily energy needs from BMR and a selected activity factor.",
      "Mifflin–St Jeor BMR × selected activity factor",
      "A rough adult estimate only. Needs vary with health conditions, pregnancy, goals, and actual activity.",
      [
        numberField("weight", "Weight", "kg", { min: 0, minExclusive: true }),
        numberField("height", "Height", "cm", { min: 0, minExclusive: true }),
        numberField("age", "Age", "years", {
          min: 18,
          max: 120,
          integer: true,
          step: 1
        }),
        selectField("sex", "Sex used by equation", maleFemaleOptions),
        selectField("activity", "Activity factor", [
          { value: "1.2", label: "Sedentary — 1.2" },
          { value: "1.375", label: "Light activity — 1.375" },
          { value: "1.55", label: "Moderate activity — 1.55" },
          { value: "1.725", label: "Very active — 1.725" },
          { value: "1.9", label: "Extra active — 1.9" }
        ])
      ],
      [
        {
          label: "Mifflin et al. A new predictive equation for resting energy expenditure. AJCN (1990)",
          url: "https://doi.org/10.1093/ajcn/51.2.241"
        }
      ],
      (values) => ({
        value: calculateCalorieRequirement(
          parseNumber(values, "weight"),
          parseNumber(values, "height"),
          parseNumber(values, "age"),
          adultSex(values.sex),
          parseNumber(values, "activity")
        ).toFixed(0),
        unit: "kcal/day"
      })
    ),
    category: "Additional Health Tools"
  },
  {
    ...medical(
      "map",
      "Mean Arterial Pressure (MAP)",
      "Approximates mean arterial pressure from systolic and diastolic pressure.",
      "MAP ≈ (systolic + 2 × diastolic) ÷ 3",
      "Approximation only; not a diagnosis or substitute for clinical assessment.",
      [
        numberField("systolic", "Systolic pressure", "mmHg", {
          min: 0,
          minExclusive: true
        }),
        numberField("diastolic", "Diastolic pressure", "mmHg", {
          min: 0,
          minExclusive: true
        })
      ],
      [
        {
          label: "StatPearls: Physiology, Mean Arterial Pressure",
          url: "https://www.ncbi.nlm.nih.gov/books/NBK538226/"
        }
      ],
      (values) => ({
        value: calculateMap(
          parseNumber(values, "systolic"),
          parseNumber(values, "diastolic")
        ).toFixed(1),
        unit: "mmHg"
      }),
      pressureValidation
    ),
    category: "Additional Health Tools"
  }
];
const futureTools = [
  ["cha2ds2-vasc", "CHA₂DS₂-VASc"],
  ["wells-score", "Wells Score"],
  ["child-pugh", "Child-Pugh"],
  ["meld-na", "MELD-Na"],
  ["parkland-formula", "Parkland Formula"],
  ["paediatric-maintenance-fluid", "Paediatric Maintenance Fluid"],
  ["apgar", "APGAR"],
  ["fib-4", "FIB-4"]
].map(([id, title]) => ({
  id,
  title,
  category: "Coming Soon",
  description: "Planned for a later phase; formula and clinical review are pending.",
  formula: "Not available yet",
  formulaVersion: "not-versioned",
  warning: "This calculator is not implemented. Do not use this card for clinical decisions.",
  sources: [],
  lastReviewed: REVIEW_DATE,
  fields: [],
  planned: true
}));
const medicalCalculators = [
  ...phaseOne,
  ...phaseTwo,
  ...additionalTools,
  ...futureTools
];
function validateCalculatorInputs(calculator, values) {
  var _a, _b, _c;
  if (calculator.planned) return null;
  for (const field of calculator.fields) {
    const raw = ((_a = values[field.key]) == null ? void 0 : _a.trim()) ?? "";
    if (!raw) return "Enter all required values to calculate.";
    if (field.type === "select") {
      if (!((_b = field.options) == null ? void 0 : _b.some((option) => option.value === raw))) {
        return "Choose a valid option.";
      }
      continue;
    }
    if (field.type === "date") {
      const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(raw);
      if (!match) {
        return "Enter a valid date.";
      }
      const [, year, month, day] = match;
      const date = /* @__PURE__ */ new Date(0);
      date.setUTCHours(0, 0, 0, 0);
      date.setUTCFullYear(Number(year), Number(month) - 1, Number(day));
      if (date.getUTCFullYear() !== Number(year) || date.getUTCMonth() !== Number(month) - 1 || date.getUTCDate() !== Number(day)) {
        return "Enter a valid date.";
      }
      continue;
    }
    if (!/^[+-]?(?:\d+(?:\.\d*)?|\.\d+)(?:[eE][+-]?\d+)?$/.test(raw)) {
      return "Enter a valid number.";
    }
    const value = Number(raw);
    if (!Number.isFinite(value)) return "Enter a valid number.";
    if (field.min !== void 0 && (field.minExclusive ? value <= field.min : value < field.min)) {
      return `${field.label} must be ${field.minExclusive ? "greater than" : "at least"} ${field.min} ${field.unit ?? ""}.`;
    }
    if (field.max !== void 0 && value > field.max) {
      return `${field.label} must be no more than ${field.max} ${field.unit ?? ""}.`;
    }
    if (field.integer && !Number.isInteger(value)) {
      return `${field.label} must be a whole number.`;
    }
  }
  return ((_c = calculator.validate) == null ? void 0 : _c.call(calculator, values)) ?? null;
}
export {
  medicalCalculators as m,
  validateCalculatorInputs as v
};
