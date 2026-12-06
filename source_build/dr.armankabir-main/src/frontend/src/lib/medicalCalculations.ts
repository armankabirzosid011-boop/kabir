export type BiologicalSex = "male" | "female";

export type GlucoseUnit = "mg/dL" | "mmol/L";

function positiveFinite(value: number, label: string): number {
	if (!Number.isFinite(value) || value <= 0) {
		throw new RangeError(`${label} must be a positive number.`);
	}
	return value;
}

function nonNegativeFinite(value: number, label: string): number {
	if (!Number.isFinite(value) || value < 0) {
		throw new RangeError(`${label} must be a non-negative number.`);
	}
	return value;
}

function requireAdultAge(age: number): number {
	if (!Number.isFinite(age) || age < 18 || age > 120) {
		throw new RangeError("Age must be between 18 and 120 years.");
	}
	return age;
}

export function calculateBmi(weightKg: number, heightCm: number): number {
	const weight = positiveFinite(weightKg, "Weight");
	const heightM = positiveFinite(heightCm, "Height") / 100;
	return weight / (heightM * heightM);
}

export function calculateHealthyWeightRange(heightCm: number): {
	minimumKg: number;
	maximumKg: number;
} {
	const heightM = positiveFinite(heightCm, "Height") / 100;
	const heightSquared = heightM * heightM;
	return {
		minimumKg: 18.5 * heightSquared,
		maximumKg: 24.9 * heightSquared,
	};
}

export function classifyAdultBmi(bmi: number): string {
	nonNegativeFinite(bmi, "BMI");
	if (bmi < 18.5) return "Below the healthy-weight range";
	if (bmi < 25) return "Healthy-weight range";
	if (bmi < 30) return "Overweight range";
	return "Obesity range";
}

export function classifyBloodPressure(
	systolicMmHg: number,
	diastolicMmHg: number,
): string {
	const systolic = positiveFinite(systolicMmHg, "Systolic pressure");
	const diastolic = positiveFinite(diastolicMmHg, "Diastolic pressure");
	if (systolic <= diastolic) {
		throw new RangeError(
			"Systolic pressure must be greater than diastolic pressure.",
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

export function convertBloodGlucose(value: number, from: GlucoseUnit): number {
	const glucose = positiveFinite(value, "Blood glucose");
	return from === "mg/dL" ? glucose / 18.0182 : glucose * 18.0182;
}

export function convertWeightToKg(value: number, unit: "kg" | "lb"): number {
	const weight = positiveFinite(value, "Weight");
	return unit === "kg" ? weight : weight * 0.45359237;
}

export function convertLengthToCm(value: number, unit: "cm" | "m"): number {
	const length = positiveFinite(value, "Length");
	return unit === "cm" ? length : length * 100;
}

export function convertTemperatureToC(
	value: number,
	unit: "C" | "F",
): number {
	const temperature = unit === "C"
		? positiveFinite(value, "Temperature")
		: (value - 32) * (5 / 9);
	if (!Number.isFinite(temperature)) {
		throw new RangeError("Temperature must be a finite number.");
	}
	return temperature;
}

export function calculateEstimatedAverageGlucose(hba1cPercent: number): {
	mgDl: number;
	mmolL: number;
} {
	const hba1c = positiveFinite(hba1cPercent, "HbA1c");
	const mgDl = 28.7 * hba1c - 46.7;
	if (!Number.isFinite(mgDl) || mgDl <= 0) {
		throw new RangeError(
			"HbA1c is outside the usable range for this equation.",
		);
	}
	return { mgDl, mmolL: mgDl / 18.0182 };
}

export function calculatePregnancyDueDate(lastMenstrualPeriod: string): string {
	const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(lastMenstrualPeriod);
	if (!match) throw new RangeError("Enter a valid last menstrual period date.");
	const [, yearText, monthText, dayText] = match;
	const date = new Date(0);
	date.setUTCHours(0, 0, 0, 0);
	date.setUTCFullYear(Number(yearText), Number(monthText) - 1, Number(dayText));
	if (
		date.getUTCFullYear() !== Number(yearText) ||
		date.getUTCMonth() !== Number(monthText) - 1 ||
		date.getUTCDate() !== Number(dayText)
	) {
		throw new RangeError("Enter a valid last menstrual period date.");
	}
	date.setUTCDate(date.getUTCDate() + 280);
	return date.toISOString().slice(0, 10);
}

function parseDateOnly(value: string, label: string): Date {
	const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value);
	const message =
		label === "date of birth"
			? "Enter a valid date of birth."
			: `Enter a valid ${label}.`;
	if (!match) throw new RangeError(message);
	const [, yearText, monthText, dayText] = match;
	const year = Number(yearText);
	const month = Number(monthText) - 1;
	const day = Number(dayText);
	const date = new Date(0);
	date.setUTCHours(0, 0, 0, 0);
	date.setUTCFullYear(year, month, day);
	if (
		year < 1 ||
		date.getUTCFullYear() !== year ||
		date.getUTCMonth() !== month ||
		date.getUTCDate() !== day
	) {
		throw new RangeError(message);
	}
	return date;
}

function addCalendarMonths(date: Date, count: number): Date {
	const totalMonths = date.getUTCFullYear() * 12 + date.getUTCMonth() + count;
	const year = Math.floor(totalMonths / 12);
	const month = totalMonths - year * 12;
	const endOfMonth = new Date(0);
	endOfMonth.setUTCHours(0, 0, 0, 0);
	endOfMonth.setUTCFullYear(year, month + 1, 0);
	const lastDayOfMonth = endOfMonth.getUTCDate();
	const result = new Date(0);
	result.setUTCHours(0, 0, 0, 0);
	result.setUTCFullYear(
		year,
		month,
		Math.min(date.getUTCDate(), lastDayOfMonth),
	);
	return result;
}

export function calculateAge(
	dateOfBirth: string,
	asOfDate?: string,
): { years: number; months: number; days: number } {
	const birthDate = parseDateOnly(dateOfBirth, "date of birth");
	const now = new Date();
	const currentDate =
		asOfDate ??
		`${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, "0")}-${String(now.getDate()).padStart(2, "0")}`;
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

	let months =
		(today.getUTCFullYear() - yearAnchor.getUTCFullYear()) * 12 +
		today.getUTCMonth() -
		yearAnchor.getUTCMonth();
	let monthAnchor = addCalendarMonths(yearAnchor, months);
	if (monthAnchor > today) {
		months -= 1;
		monthAnchor = addCalendarMonths(yearAnchor, months);
	}
	const days = (today.getTime() - monthAnchor.getTime()) / 86_400_000;
	return { years, months, days };
}

export function calculateBmr(
	weightKg: number,
	heightCm: number,
	ageYears: number,
	sex: BiologicalSex,
): number {
	const weight = positiveFinite(weightKg, "Weight");
	const height = positiveFinite(heightCm, "Height");
	const age = requireAdultAge(ageYears);
	return 10 * weight + 6.25 * height - 5 * age + (sex === "male" ? 5 : -161);
}

export function calculateIdealBodyWeight(
	heightCm: number,
	sex: BiologicalSex,
): number {
	const heightInches = positiveFinite(heightCm, "Height") / 2.54;
	const baseWeight = sex === "male" ? 50 : 45.5;
	return baseWeight + 2.3 * (heightInches - 60);
}

export function calculateBsa(weightKg: number, heightCm: number): number {
	const weight = positiveFinite(weightKg, "Weight");
	const height = positiveFinite(heightCm, "Height");
	return Math.sqrt((height * weight) / 3600);
}

export function calculateCalorieRequirement(
	weightKg: number,
	heightCm: number,
	ageYears: number,
	sex: BiologicalSex,
	activityFactor: number,
): number {
	const factor = positiveFinite(activityFactor, "Activity factor");
	return calculateBmr(weightKg, heightCm, ageYears, sex) * factor;
}

export function calculateCreatinineClearance(
	ageYears: number,
	weightKg: number,
	creatinineMgDl: number,
	sex: BiologicalSex,
): number {
	const age = requireAdultAge(ageYears);
	const weight = positiveFinite(weightKg, "Weight");
	const creatinine = positiveFinite(creatinineMgDl, "Serum creatinine");
	const clearance = ((140 - age) * weight) / (72 * creatinine);
	return sex === "female" ? clearance * 0.85 : clearance;
}

export function calculateEgfr2021(
	creatinineMgDl: number,
	ageYears: number,
	sex: BiologicalSex,
): number {
	const creatinine = positiveFinite(creatinineMgDl, "Serum creatinine");
	const age = requireAdultAge(ageYears);
	const kappa = sex === "female" ? 0.7 : 0.9;
	const alpha = sex === "female" ? -0.241 : -0.302;
	const sexFactor = sex === "female" ? 1.012 : 1;
	return (
		142 *
		Math.min(creatinine / kappa, 1) ** alpha *
		Math.max(creatinine / kappa, 1) ** -1.2 *
		0.9938 ** age *
		sexFactor
	);
}

export function calculateCorrectedCalcium(
	calciumMgDl: number,
	albuminGDl: number,
): number {
	const calcium = positiveFinite(calciumMgDl, "Total calcium");
	const albumin = nonNegativeFinite(albuminGDl, "Albumin");
	return calcium + 0.8 * (4 - albumin);
}

export function calculateAnionGap(
	sodiumMmolL: number,
	chlorideMmolL: number,
	bicarbonateMmolL: number,
): number {
	const sodium = positiveFinite(sodiumMmolL, "Sodium");
	const chloride = positiveFinite(chlorideMmolL, "Chloride");
	const bicarbonate = positiveFinite(bicarbonateMmolL, "Bicarbonate");
	return sodium - chloride - bicarbonate;
}

export function calculateMap(
	systolicMmHg: number,
	diastolicMmHg: number,
): number {
	const systolic = positiveFinite(systolicMmHg, "Systolic pressure");
	const diastolic = positiveFinite(diastolicMmHg, "Diastolic pressure");
	if (systolic <= diastolic) {
		throw new RangeError(
			"Systolic pressure must be greater than diastolic pressure.",
		);
	}
	return (systolic + 2 * diastolic) / 3;
}

export function calculateCurb65(input: {
	confusion: boolean;
	ureaMmolL: number;
	respiratoryRate: number;
	systolicMmHg: number;
	diastolicMmHg: number;
	ageYears: number;
}): number {
	const urea = nonNegativeFinite(input.ureaMmolL, "Urea");
	const respiratoryRate = nonNegativeFinite(
		input.respiratoryRate,
		"Respiratory rate",
	);
	const systolic = positiveFinite(input.systolicMmHg, "Systolic pressure");
	const diastolic = positiveFinite(input.diastolicMmHg, "Diastolic pressure");
	const age = nonNegativeFinite(input.ageYears, "Age");
	if (systolic <= diastolic) {
		throw new RangeError(
			"Systolic pressure must be greater than diastolic pressure.",
		);
	}
	return (
		Number(input.confusion) +
		Number(urea > 7) +
		Number(respiratoryRate >= 30) +
		Number(systolic < 90 || diastolic <= 60) +
		Number(age >= 65)
	);
}

export function calculateGlasgowComaScale(
	eye: number,
	verbal: number,
	motor: number,
): number {
	const components = [
		{ value: eye, min: 1, max: 4, label: "Eye response" },
		{ value: verbal, min: 1, max: 5, label: "Verbal response" },
		{ value: motor, min: 1, max: 6, label: "Motor response" },
	];
	for (const component of components) {
		if (
			!Number.isInteger(component.value) ||
			component.value < component.min ||
			component.value > component.max
		) {
			throw new RangeError(
				`${component.label} must be an integer from ${component.min} to ${component.max}.`,
			);
		}
	}
	return eye + verbal + motor;
}

export type News2OxygenScale = 1 | 2;
export type News2Consciousness =
	| "alert"
	| "confusion"
	| "voice"
	| "pain"
	| "unresponsive";

export interface News2Input {
	respiratoryRate: number;
	oxygenSaturation: number;
	oxygenScale: News2OxygenScale;
	supplementalOxygen: boolean;
	systolicMmHg: number;
	pulseBpm: number;
	temperatureC: number;
	consciousness: News2Consciousness;
}

export interface News2Result {
	total: number;
	risk: "low" | "medium" | "high";
	hasSingleParameterScoreThree: boolean;
	components: Record<string, number>;
}

function scoreNews2OxygenSaturation(
	saturation: number,
	scale: News2OxygenScale,
): number {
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

export function calculateNews2(input: News2Input): News2Result {
	const respiratoryRate = positiveFinite(
		input.respiratoryRate,
		"Respiratory rate",
	);
	const oxygenSaturation = positiveFinite(
		input.oxygenSaturation,
		"Oxygen saturation",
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
	if (
		!["alert", "confusion", "voice", "pain", "unresponsive"].includes(
			input.consciousness,
		)
	) {
		throw new RangeError("Choose a valid consciousness response.");
	}

	const components = {
		respiratoryRate:
			respiratoryRate <= 8
				? 3
				: respiratoryRate <= 11
					? 1
					: respiratoryRate <= 20
						? 0
						: respiratoryRate <= 24
							? 2
							: 3,
		oxygenSaturation: scoreNews2OxygenSaturation(
			oxygenSaturation,
			input.oxygenScale,
		),
		supplementalOxygen: input.supplementalOxygen ? 2 : 0,
		systolicBloodPressure:
			systolic <= 90
				? 3
				: systolic <= 100
					? 2
					: systolic <= 110
						? 1
						: systolic <= 219
							? 0
							: 3,
		pulse:
			pulse <= 40
				? 3
				: pulse <= 50
					? 1
					: pulse <= 90
						? 0
						: pulse <= 110
							? 1
							: pulse <= 130
								? 2
								: 3,
		consciousness: input.consciousness === "alert" ? 0 : 3,
		temperature:
			temperature <= 35
				? 3
				: temperature <= 36
					? 1
					: temperature <= 38
						? 0
						: temperature <= 39
							? 1
							: 2,
	};
	const total = Object.values(components).reduce(
		(sum, componentScore) => sum + componentScore,
		0,
	);
	return {
		total,
		risk: total >= 7 ? "high" : total >= 5 ? "medium" : "low",
		hasSingleParameterScoreThree: Object.values(components).some(
			(componentScore) => componentScore === 3,
		),
		components,
	};
}

export function calculateQsofa(input: {
	respiratoryRate: number;
	systolicMmHg: number;
	alteredMentalStatus: boolean;
}): number {
	const respiratoryRate = nonNegativeFinite(
		input.respiratoryRate,
		"Respiratory rate",
	);
	const systolic = positiveFinite(input.systolicMmHg, "Systolic pressure");
	return (
		Number(respiratoryRate >= 22) +
		Number(systolic <= 100) +
		Number(input.alteredMentalStatus)
	);
}
