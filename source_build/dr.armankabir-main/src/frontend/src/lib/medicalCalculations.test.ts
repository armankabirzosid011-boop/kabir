import bangla from "@/i18n/bn.json";
import english from "@/i18n/en.json";
import { describe, expect, it } from "vitest";
import {
	calculateAge,
	calculateAnionGap,
	calculateBmi,
	calculateBsa,
	calculateCorrectedCalcium,
	calculateCreatinineClearance,
	calculateCurb65,
	calculateEgfr2021,
	calculateEstimatedAverageGlucose,
	calculateGlasgowComaScale,
	calculateHealthyWeightRange,
	calculateNews2,
	calculatePregnancyDueDate,
	calculateQsofa,
	classifyAdultBmi,
	classifyBloodPressure,
	convertBloodGlucose,
	convertLengthToCm,
	convertTemperatureToC,
	convertWeightToKg,
} from "./medicalCalculations";
import {
	medicalCalculators,
	validateCalculatorInputs,
} from "./medicalCalculatorCatalog";

describe("patient calculator reference examples", () => {
	it("calculates age with calendar years, months, and days", () => {
		expect(calculateAge("1990-10-19", "2026-12-01")).toEqual({
			years: 36,
			months: 1,
			days: 12,
		});
		expect(calculateAge("2024-01-31", "2024-02-29")).toEqual({
			years: 0,
			months: 1,
			days: 0,
		});
		expect(calculateAge("2000-02-29", "2025-02-28")).toEqual({
			years: 25,
			months: 0,
			days: 0,
		});
		expect(() => calculateAge("2026-12-02", "2026-12-01")).toThrow(
			"Date of birth cannot be in the future.",
		);
		expect(() => calculateAge("2026-02-29", "2026-12-01")).toThrow(
			"Enter a valid date of birth.",
		);
	});

	it("calculates adult BMI and the corresponding healthy-weight interval", () => {
		expect(calculateBmi(70, 175)).toBeCloseTo(22.86, 2);
		expect(classifyAdultBmi(22.86)).toBe("Healthy-weight range");
		expect(calculateHealthyWeightRange(175)).toEqual({
			minimumKg: 56.65625,
			maximumKg: 76.25625,
		});
	});

	it("classifies blood pressure using the higher systolic or diastolic category", () => {
		expect(classifyBloodPressure(119, 79)).toBe("Normal range");
		expect(classifyBloodPressure(125, 78)).toBe("Elevated range");
		expect(classifyBloodPressure(128, 85)).toBe("Stage 1 hypertension range");
		expect(classifyBloodPressure(140, 90)).toBe("Stage 2 hypertension range");
		expect(classifyBloodPressure(181, 80)).toBe("Hypertensive crisis range");
		expect(() => classifyBloodPressure(80, 120)).toThrow(RangeError);
	});

	it("converts glucose values in both directions", () => {
		expect(convertBloodGlucose(180, "mg/dL")).toBeCloseTo(9.99, 2);
		expect(convertBloodGlucose(10, "mmol/L")).toBeCloseTo(180.18, 2);
		expect(() => convertBloodGlucose(0, "mg/dL")).toThrow(RangeError);
	});

	it("converts common weight, length, and temperature units deterministically", () => {
		expect(convertWeightToKg(154.3236, "lb")).toBeCloseTo(70, 2);
		expect(convertWeightToKg(70, "kg")).toBe(70);
		expect(convertLengthToCm(1.75, "m")).toBe(175);
		expect(convertLengthToCm(175, "cm")).toBe(175);
		expect(convertTemperatureToC(98.6, "F")).toBeCloseTo(37, 1);
		expect(convertTemperatureToC(37, "C")).toBe(37);
	});

	it("estimates average glucose from HbA1c and rejects an invalid result", () => {
		const result = calculateEstimatedAverageGlucose(7);
		expect(result.mgDl).toBeCloseTo(154.2, 1);
		expect(result.mmolL).toBeCloseTo(8.56, 1);
		expect(() => calculateEstimatedAverageGlucose(1)).toThrow(RangeError);
	});

	it("estimates an LMP-based due date and rejects invalid calendar dates", () => {
		expect(calculatePregnancyDueDate("2024-01-01")).toBe("2024-10-07");
		expect(() => calculatePregnancyDueDate("2024-02-30")).toThrow(RangeError);
	});

	it("calculates Mosteller body surface area", () => {
		expect(calculateBsa(65, 170)).toBeCloseTo(1.75, 2);
	});
});

describe("clinical calculator reference examples", () => {
	it("calculates 2021 CKD-EPI eGFR estimates", () => {
		expect(calculateEgfr2021(1, 60, "male")).toBeCloseTo(86.2, 1);
		expect(calculateEgfr2021(1, 60, "female")).toBeCloseTo(64.5, 1);
		expect(() => calculateEgfr2021(0, 60, "male")).toThrow(RangeError);
		expect(() => calculateEgfr2021(1, 17, "male")).toThrow(RangeError);
	});

	it("calculates Cockcroft–Gault creatinine clearance", () => {
		expect(calculateCreatinineClearance(65, 70, 1, "male")).toBeCloseTo(
			72.9,
			1,
		);
		expect(calculateCreatinineClearance(65, 70, 1, "female")).toBeCloseTo(
			62.0,
			1,
		);
	});

	it("scores all CURB-65 criteria and validates blood pressure ordering", () => {
		expect(
			calculateCurb65({
				confusion: true,
				ureaMmolL: 8,
				respiratoryRate: 30,
				systolicMmHg: 89,
				diastolicMmHg: 61,
				ageYears: 65,
			}),
		).toBe(5);
		expect(() =>
			calculateCurb65({
				confusion: false,
				ureaMmolL: 4,
				respiratoryRate: 18,
				systolicMmHg: 60,
				diastolicMmHg: 80,
				ageYears: 50,
			}),
		).toThrow(RangeError);
	});

	it("sums GCS components and rejects invalid component scores", () => {
		expect(calculateGlasgowComaScale(4, 5, 6)).toBe(15);
		expect(calculateGlasgowComaScale(1, 1, 1)).toBe(3);
		expect(() => calculateGlasgowComaScale(0, 5, 6)).toThrow(RangeError);
		expect(() => calculateGlasgowComaScale(4, 2.5, 6)).toThrow(RangeError);
	});

	it("scores the full NEWS2 inputs and flags a single parameter score of 3", () => {
		const result = calculateNews2({
			respiratoryRate: 22,
			oxygenSaturation: 92,
			oxygenScale: 1,
			supplementalOxygen: true,
			systolicMmHg: 105,
			pulseBpm: 120,
			temperatureC: 38.2,
			consciousness: "confusion",
		});
		expect(result.total).toBe(13);
		expect(result.risk).toBe("high");
		expect(result.hasSingleParameterScoreThree).toBe(true);
		expect(
			calculateNews2({
				respiratoryRate: 12,
				oxygenSaturation: 97,
				oxygenScale: 2,
				supplementalOxygen: false,
				systolicMmHg: 120,
				pulseBpm: 80,
				temperatureC: 37,
				consciousness: "alert",
			}).components.oxygenSaturation,
		).toBe(3);
		expect(() =>
			calculateNews2({
				respiratoryRate: 12,
				oxygenSaturation: 101,
				oxygenScale: 1,
				supplementalOxygen: false,
				systolicMmHg: 120,
				pulseBpm: 80,
				temperatureC: 37,
				consciousness: "alert",
			}),
		).toThrow(RangeError);
	});

	it("scores qSOFA without treating it as a sepsis diagnosis", () => {
		expect(
			calculateQsofa({
				respiratoryRate: 22,
				systolicMmHg: 100,
				alteredMentalStatus: true,
			}),
		).toBe(3);
		expect(
			calculateQsofa({
				respiratoryRate: 21,
				systolicMmHg: 101,
				alteredMentalStatus: false,
			}),
		).toBe(0);
	});

	it("calculates corrected calcium and anion gap without invented reference ranges", () => {
		expect(calculateCorrectedCalcium(8, 3)).toBeCloseTo(8.8, 2);
		expect(calculateAnionGap(140, 104, 24)).toBe(12);
	});
});

describe("calculator catalog and input validation", () => {
	it("includes each requested tool and keeps Phase 3 tools unavailable", () => {
		const ids = new Set(medicalCalculators.map((calculator) => calculator.id));
		for (const id of [
			"age-calculator",
			"bmi-healthy-weight",
			"blood-pressure",
			"glucose-converter",
			"hba1c-eag",
			"pregnancy-due-date",
			"bsa",
			"egfr-2021",
			"creatinine-clearance",
			"curb-65",
			"gcs",
			"news2",
			"qsofa",
			"corrected-calcium",
			"anion-gap",
		]) {
			expect(ids.has(id)).toBe(true);
		}
		for (const id of [
			"cha2ds2-vasc",
			"wells-score",
			"child-pugh",
			"meld-na",
			"parkland-formula",
			"paediatric-maintenance-fluid",
			"apgar",
			"fib-4",
		]) {
			expect(
				medicalCalculators.find((calculator) => calculator.id === id)?.planned,
			).toBe(true);
		}
	});

	it("provides English and Bangla copy for every calculator card and input", () => {
		const localizedStrings = medicalCalculators.flatMap((calculator) => [
			calculator.title,
			calculator.description,
			calculator.warning,
			...calculator.fields.flatMap((field) => [
				field.label,
				...(field.options ?? []).map((option) => option.label),
			]),
		]);
		for (const text of localizedStrings) {
			expect(
				Object.hasOwn(english, text),
				`Missing English copy: ${text}`,
			).toBe(true);
			expect(Object.hasOwn(bangla, text), `Missing Bangla copy: ${text}`).toBe(
				true,
			);
		}
	});

	it("rejects missing, non-finite, out-of-range, and invalid categorical inputs", () => {
		const bmi = medicalCalculators.find(
			(calculator) => calculator.id === "bmi-healthy-weight",
		);
		const bloodPressure = medicalCalculators.find(
			(calculator) => calculator.id === "blood-pressure",
		);
		const gcs = medicalCalculators.find(
			(calculator) => calculator.id === "gcs",
		);
		const news2 = medicalCalculators.find(
			(calculator) => calculator.id === "news2",
		);
		if (!bmi || !bloodPressure || !gcs || !news2) {
			throw new Error("Expected calculators are missing from the catalog.");
		}
		expect(validateCalculatorInputs(bmi, {})).toBe(
			"Enter all required values to calculate.",
		);
		expect(
			validateCalculatorInputs(bmi, {
				weight: "NaN",
				height: "170",
				age: "30",
			}),
		).toBe("Enter a valid number.");
		expect(
			validateCalculatorInputs(bmi, {
				weight: "0x46",
				height: "170",
				age: "30",
			}),
		).toBe("Enter a valid number.");
		expect(
			validateCalculatorInputs(bmi, {
				weight: "0",
				height: "170",
				age: "30",
			}),
		).toContain("greater than");
		expect(
			validateCalculatorInputs(bmi, {
				weight: "70",
				height: "170",
				age: "19",
			}),
		).toContain("at least 20");
		expect(
			validateCalculatorInputs(bmi, {
				weight: "70",
				height: "170",
				age: "20",
			}),
		).toBeNull();
		expect(
			validateCalculatorInputs(bloodPressure, {
				systolic: "100",
				diastolic: "100",
			}),
		).toBe("Systolic pressure must be greater than diastolic pressure.");
		expect(
			validateCalculatorInputs(gcs, { eye: "5", verbal: "5", motor: "6" }),
		).toBe("Choose a valid option.");
		expect(
			validateCalculatorInputs(news2, {
				respiratoryRate: "12",
				oxygenSaturation: "101",
				oxygenScale: "1",
				supplementalOxygen: "false",
				systolic: "120",
				pulse: "80",
				temperature: "37",
				consciousness: "alert",
			}),
		).toContain("no more than 100");
	});

	it("includes formula versions and enforces the Devine height limitation", () => {
		for (const calculator of medicalCalculators) {
			expect(calculator.formulaVersion.length).toBeGreaterThan(0);
		}
		const idealWeight = medicalCalculators.find(
			(calculator) => calculator.id === "ideal-body-weight",
		);
		if (!idealWeight) throw new Error("Expected ideal body weight calculator.");
		expect(
			validateCalculatorInputs(idealWeight, {
				height: "150",
				sex: "male",
			}),
	).toContain("5 ft");
		expect(
			validateCalculatorInputs(idealWeight, {
				height: "175",
				sex: "male",
			}),
		).toBeNull();
	});
});
