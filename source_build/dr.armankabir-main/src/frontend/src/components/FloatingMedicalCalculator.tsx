import { Button } from "@/components/ui/button";
import {
	Dialog,
	DialogClose,
	DialogContent,
	DialogDescription,
	DialogFooter,
	DialogHeader,
	DialogTitle,
} from "@/components/ui/dialog";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import {
	type MedicalCalculator,
	medicalCalculators,
	validateCalculatorInputs,
} from "@/lib/medicalCalculatorCatalog";
import { AlertTriangle, Calculator } from "lucide-react";
import { type FormEvent, useMemo, useState } from "react";

const availableCalculators = medicalCalculators.filter(
	(calculator) =>
		!calculator.planned && typeof calculator.calculate === "function",
);

function localDateToday() {
	const now = new Date();
	return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, "0")}-${String(now.getDate()).padStart(2, "0")}`;
}

export default function FloatingMedicalCalculator() {
	const [open, setOpen] = useState(false);
	const [query, setQuery] = useState("");
	const [selectedId, setSelectedId] = useState("age-calculator");
	const [values, setValues] = useState<Record<string, string>>({});
	const [error, setError] = useState<string | null>(null);
	const [result, setResult] = useState<ReturnType<
		NonNullable<MedicalCalculator["calculate"]>
	> | null>(null);

	const selected = availableCalculators.find(
		(calculator) => calculator.id === selectedId,
	);
	const filteredCalculators = useMemo(() => {
		const normalizedQuery = query.trim().toLocaleLowerCase();
		if (!normalizedQuery) return availableCalculators;
		return availableCalculators.filter((calculator) =>
			[
				calculator.title,
				calculator.description,
				calculator.formula,
				calculator.category,
			]
				.join(" ")
				.toLocaleLowerCase()
				.includes(normalizedQuery),
		);
	}, [query]);

	const clearInputs = () => {
		setValues({});
		setError(null);
		setResult(null);
	};

	const close = (nextOpen: boolean) => {
		setOpen(nextOpen);
		if (!nextOpen) {
			setQuery("");
			setSelectedId("age-calculator");
			clearInputs();
		}
	};

	const selectCalculator = (id: string) => {
		setSelectedId(id);
		clearInputs();
	};

	const updateValue = (key: string, value: string) => {
		setValues((current) => ({ ...current, [key]: value }));
		setError(null);
		setResult(null);
	};

	const calculate = (event: FormEvent<HTMLFormElement>) => {
		event.preventDefault();
		if (!selected?.calculate) return;
		const validationMessage = validateCalculatorInputs(selected, values);
		if (validationMessage) {
			setError(validationMessage);
			setResult(null);
			return;
		}
		try {
			setResult(selected.calculate(values));
			setError(null);
		} catch (calculationError) {
			if (calculationError instanceof RangeError) {
				setError(calculationError.message);
				setResult(null);
				return;
			}
			throw calculationError;
		}
	};

	return (
		<>
			<Button
				type="button"
				className="fixed bottom-20 right-4 z-40 gap-2 rounded-full shadow-xl md:bottom-6 md:right-6"
				onClick={() => setOpen(true)}
				aria-label="Medical Calculator"
				data-ocid="landing.medical_calculator.open_button"
			>
				<Calculator className="size-4" aria-hidden="true" />
				<span>Medical Calculator</span>
			</Button>

			<Dialog open={open} onOpenChange={close}>
				<DialogContent className="flex max-h-[90dvh] flex-col overflow-y-auto sm:max-w-xl">
					<DialogHeader className="pr-6">
						<DialogTitle>Medical Calculator</DialogTitle>
						<DialogDescription>
							Educational estimates only. Confirm results with a qualified
							healthcare professional.
						</DialogDescription>
					</DialogHeader>

					<div className="space-y-2">
						<Label htmlFor="floating-calculator-search">
							Search calculators
						</Label>
						<Input
							id="floating-calculator-search"
							type="search"
							value={query}
							onChange={(event) => setQuery(event.target.value)}
							placeholder="Search calculators"
						/>
						<fieldset className="flex max-h-32 flex-wrap gap-2 overflow-y-auto rounded-md border p-2">
							<legend className="sr-only">Select a calculator</legend>
							{filteredCalculators.map((calculator) => (
								<button
									key={calculator.id}
									type="button"
									aria-pressed={calculator.id === selectedId}
									onClick={() => selectCalculator(calculator.id)}
									className={`rounded-md border px-3 py-1.5 text-left text-sm ${
										calculator.id === selectedId
											? "border-primary bg-primary/10 text-primary"
											: "border-border hover:bg-accent"
									}`}
								>
									{calculator.title}
								</button>
							))}
							{filteredCalculators.length === 0 && (
								<p className="px-2 py-1 text-sm text-muted-foreground">
									No calculators match your search.
								</p>
							)}
						</fieldset>
					</div>

					{selected && (
						<form onSubmit={calculate} className="space-y-4">
							<div>
								<h3 className="font-semibold">{selected.title}</h3>
								<p className="text-sm text-muted-foreground">
									{selected.description}
								</p>
								<p className="mt-2 text-xs text-muted-foreground">
									Formula: {selected.formula}
								</p>
								<p className="text-xs text-muted-foreground">
									Formula version: {selected.formulaVersion}
								</p>
							</div>

							<div className="grid gap-3 sm:grid-cols-2">
								{selected.fields.map((field) => {
									const inputId = `floating-${selected.id}-${field.key}`;
									return (
										<div key={field.key} className="space-y-1.5">
											<Label htmlFor={inputId}>
												{field.label}
												{field.unit && (
													<span className="ml-1 font-normal text-muted-foreground">
														({field.unit})
													</span>
												)}
											</Label>
											{field.type === "select" ? (
												<select
													id={inputId}
													value={values[field.key] ?? ""}
													onChange={(event) =>
														updateValue(field.key, event.target.value)
													}
													className="h-10 w-full rounded-md border border-input bg-background px-3 text-sm"
												>
													<option value="">Select</option>
													{field.options?.map((option) => (
														<option key={option.value} value={option.value}>
															{option.label}
														</option>
													))}
												</select>
											) : (
												<Input
													id={inputId}
													type={field.type}
													inputMode={
														field.type === "number" ? "decimal" : undefined
													}
													min={field.min}
													max={
														field.type === "date" ? localDateToday() : field.max
													}
													step={field.step}
													value={values[field.key] ?? ""}
													onChange={(event) =>
														updateValue(field.key, event.target.value)
													}
												/>
											)}
										</div>
									);
								})}
							</div>

							{error && (
								<p
									role="alert"
									className="text-sm font-medium text-destructive"
								>
									<AlertTriangle
										className="mr-1 inline size-4"
										aria-hidden="true"
									/>
									{error}
								</p>
							)}

							{result && (
								<section
									className="space-y-1 rounded-lg border border-primary/20 bg-primary/5 p-4"
									aria-live="polite"
									aria-label="Calculation result"
								>
									<p className="text-xs font-semibold uppercase tracking-wide text-muted-foreground">
										Result
									</p>
									<p className="break-words text-xl font-bold text-primary">
										{result.value} {result.unit}
									</p>
									{result.interpretation && (
										<p className="text-sm">{result.interpretation}</p>
									)}
									{result.details?.map((detail) => (
										<p key={detail} className="text-sm text-muted-foreground">
											{detail}
										</p>
									))}
								</section>
							)}

							<p className="text-xs text-muted-foreground">
								{selected.warning}
							</p>
							<DialogFooter className="gap-2 sm:gap-2">
								<Button type="button" variant="outline" onClick={clearInputs}>
									Reset
								</Button>
								<Button type="submit">Calculate</Button>
								<DialogClose asChild>
									<Button type="button" variant="ghost">
										Close
									</Button>
								</DialogClose>
							</DialogFooter>
						</form>
					)}
				</DialogContent>
			</Dialog>
		</>
	);
}
