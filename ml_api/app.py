from flask import Flask, request, jsonify
from flask_cors import CORS
import joblib
import numpy as np
import os
from model import LoanPredictor

app = Flask(__name__)
CORS(app)

# Initialize model
predictor = LoanPredictor()

# Try to load pre-trained model, if not exists train a new one
model_path = 'loan_model.pkl'
if os.path.exists(model_path):
    predictor.load_model(model_path)
else:
    print("Training new model...")
    predictor.train()
    predictor.save_model(model_path)

@app.route('/predict', methods=['POST'])
def predict():
    try:
        data = request.get_json()
        
        # Required fields
        monthly_income = float(data.get('monthly_income', 0))
        monthly_expenses = float(data.get('monthly_expenses', 0))
        loan_amount = float(data.get('loan_amount', 0))
        tenure_months = int(data.get('tenure_months', 1))
        employment_type = data.get('employment_type', 'unemployed')
        education = data.get('education', 'other')
        has_existing_loans = bool(data.get('has_existing_loans', False))
        credit_score = int(data.get('credit_score', 300))
        
        # Make prediction
        result = predictor.predict(
            monthly_income=monthly_income,
            monthly_expenses=monthly_expenses,
            loan_amount=loan_amount,
            tenure_months=tenure_months,
            employment_type=employment_type,
            education=education,
            has_existing_loans=has_existing_loans,
            credit_score=credit_score
        )
        
        return jsonify(result)
    
    except Exception as e:
        return jsonify({
            'approved': False,
            'risk_score': 100,
            'reason': f'Prediction error: {str(e)}'
        }), 500

@app.route('/health', methods=['GET'])
def health():
    return jsonify({'status': 'healthy', 'service': 'credigo-ml-api'})

if __name__ == '__main__':
    app.run(host='0.0.0.0', port=5000, debug=True)
