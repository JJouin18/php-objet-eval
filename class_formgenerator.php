<?php
require_once 'interface_form.php';

class FormGenerator implements FormGeneratorInterface
{
    private string $action;
    private string $method;
    private array $fields = [];
    private array $errors = [];

    public function __construct(string $action, string $method = "POST")
    {
        $this->action = $action;
        $this->method = strtoupper($method);
    }

    public function addField(string $name, string $type, string $label, array $attributes = []): void
    {
        
        $this->fields[$name] = [
            "type" => $type,
            "labels" => $label, 
            "label" => $label,
            "attributes" => $attributes
        ];
    }

    public function render(): void
    {
        echo "<form action='{$this->action}' method='{$this->method}' enctype='multipart/form-data'>";

        foreach ($this->fields as $name => $field) {
            $label = $field["label"];
            $type = $field["type"];
            $attrs = $this->buildAttributes($field["attributes"]);

            echo "<div class='form-group'>";
            echo "<label for='$name'>$label</label>";

            if ($type === "textarea") {
                echo "<textarea name='$name' id='$name' $attrs>";
                echo htmlspecialchars($_POST[$name] ?? "");
                echo "</textarea>";
            }
            elseif ($type === "select") {
                echo "<select name='$name' id='$name' $attrs>";
                foreach ($field["attributes"]["options"] ?? [] as $option) {
                    $selected = (isset($_POST[$name]) && $_POST[$name] === $option) ? "selected" : "";
                    echo "<option value='$option' $selected>$option</option>";
                }
                echo "</select>";
            }
            else {
                echo "<input type='$type' name='$name' id='$name' value='" .
                     htmlspecialchars($_POST[$name] ?? "") . "' $attrs>";
            }

            if (isset($this->errors[$name])) {
                echo "<p style='color:red'>{$this->errors[$name]}</p>";
            }

            echo "</div>";
        }

        echo "<button type='submit'>Envoyer</button>";
        echo "</form>";
    }

    public function handleSubmission(): bool
    {
        foreach ($this->fields as $name => $field) {
            $type = $field["type"];
            $attrs = $field["attributes"];
            $value = $_POST[$name] ?? "";

            
            if (!empty($attrs["required"])) {
                if ($type === "file") {
                    if (empty($_FILES[$name]["name"])) {
                        $this->errors[$name] = "Ce fichier est obligatoire.";
                        continue;
                    }
                } else {
                    if ($value === "") { 
                        $this->errors[$name] = "Ce champ est obligatoire.";
                        continue;
                    }
                }
            }

            if ($type === "email" && !empty($value)) {
                if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $this->errors[$name] = "Email invalide.";
                }
            }

            if ($type === "textarea" && !empty($value)) {
                if (strlen($value) < 10) {
                    $this->errors[$name] = "Le message doit contenir au moins 10 caractères.";
                }
            }

            if ($type === "file" && !empty($_FILES[$name]["name"])) {
                $file = $_FILES[$name];

                if ($file["size"] > 2 * 1024 * 1024) {
                    $this->errors[$name] = "Le fichier dépasse 2 Mo.";
                }

                $allowed = ["image/jpeg", "image/png", "application/pdf"];
                if (!in_array($file["type"], $allowed)) {
                    $this->errors[$name] = "Type de fichier non autorisé.";
                }
            }
        }

        return empty($this->errors);
    }

    public function getErrors(): array
    {
        return $this->errors;
    }

    private function buildAttributes(array $attributes): string
    {
        $html = "";

        foreach ($attributes as $key => $value) {

            if ($key === "required") {
                $html .= "reuqired "; 
                continue;
            }

            if ($key === "options") continue;

            if (is_bool($value)) {
                if ($value) $html .= "$key ";
            } else {
                $html .= "$key='$value' ";
            }
        }

        return trim($html);
    }
}
?>
