import numpy as np
import pandas as pd
from sklearn.ensemble import RandomForestClassifier, GradientBoostingRegressor
from sklearn.model_selection import train_test_split
from sklearn.preprocessing import LabelEncoder
import joblib
import warnings
warnings.filterwarnings('ignore')

class LoanPredictor:
    def __init__(self):
        self.approval_model = None
        self.risk_model = None
        self.employment_encoder = LabelEncoder()
        self.education_encoder = LabelEncoder()
        self.is_trained = False
    
    def generate_training_data(self, n_samples=5000):
        """Generate synthetic training data"""
        np.random.seed(42)
        
        data = {
            'monthly_income': np.random.lognormal(10, 0.5, n_samples),  # ~₹15,000-₹50,000
            'monthly_expenses': np.random.lognormal(9.5, 0.6, n_samples),  # ~₹5,000-₹40,000
            'loan_amount': np.random.uniform(500, 50000, n_samples),
            'tenure_months': np.random.randint(1, 25, n_samples),
            'employment_type': np.random.choice(['salaried', 'self_employed', 'student', 'unemployed'], n_samples),
            'education': np.random.choice(['high_school', 'graduate', 'post_graduate', 'other'], n_samples),
            'has_existing_loans': np.random.choice([0, 1], n_samples, p=[0.7, 0.3]),
            'credit_score': np.random.randint(300, 901, n_samples),
        }
        
        df = pd.DataFrame(data)
        
        # Generate approval decisions based on rules
        approvals = []
        risk_scores = []
        
        for _, row in df.iterrows():
            risk = 50
            
            # Income to loan ratio
            income_to_loan = row['monthly_income'] / row['loan_amount']
            if income_to_loan < 0.5:
                risk += 20
            elif income_to_loan > 1.5:
                risk -= 15
            
            # Expense ratio
            expense_ratio = row['monthly_expenses'] / row['monthly_income']
            if expense_ratio > 0.7:
                risk += 15
            elif expense_ratio < 0.3:
                risk -= 10
            
            # Credit score impact
            if row['credit_score'] < 500:
                risk += 25
            elif row['credit_score'] > 700:
                risk -= 15
            
            # Employment type
            if row['employment_type'] == 'unemployed':
                risk += 30
            elif row['employment_type'] == 'salaried':
                risk -= 10
            
            # Existing loans
            if row['has_existing_loans']:
                risk += 10
            
            # Clamp risk score
            risk = max(0, min(100, risk))
            risk_scores.append(risk)
            
            # Approve if risk is low enough
            approved = 1 if risk <= 60 else 0
            approvals.append(approved)
        
        df['approved'] = approvals
        df['risk_score'] = risk_scores
        
        return df
    
    def train(self):
        """Train the ML models"""
        # Generate training data
        df = self.generate_training_data(5000)
        
        # Encode categorical variables
        df['employment_encoded'] = self.employment_encoder.fit_transform(df['employment_type'])
        df['education_encoded'] = self.education_encoder.fit_transform(df['education'])
        
        # Features
        feature_cols = [
            'monthly_income', 'monthly_expenses', 'loan_amount', 'tenure_months',
            'employment_encoded', 'education_encoded', 'has_existing_loans', 'credit_score'
        ]
        
        X = df[feature_cols]
        y_approval = df['approved']
        y_risk = df['risk_score']
        
        # Split data
        X_train, X_test, y_approval_train, y_approval_test = train_test_split(
            X, y_approval, test_size=0.2, random_state=42
        )
        _, _, y_risk_train, y_risk_test = train_test_split(
            X, y_risk, test_size=0.2, random_state=42
        )
        
        # Train approval classifier
        self.approval_model = RandomForestClassifier(
            n_estimators=100,
            max_depth=10,
            random_state=42
        )
        self.approval_model.fit(X_train, y_approval_train)
        
        # Train risk score regressor
        self.risk_model = GradientBoostingRegressor(
            n_estimators=100,
            max_depth=5,
            random_state=42
        )
        self.risk_model.fit(X_train, y_risk_train)
        
        # Calculate accuracies
        approval_accuracy = self.approval_model.score(X_test, y_approval_test)
        risk_accuracy = self.risk_model.score(X_test, y_risk_test)
        
        print(f"Model trained successfully!")
        print(f"Approval prediction accuracy: {approval_accuracy:.2%}")
        print(f"Risk score R²: {risk_accuracy:.2%}")
        
        self.is_trained = True
        return self
    
    def predict(self, monthly_income, monthly_expenses, loan_amount, tenure_months,
                employment_type, education, has_existing_loans, credit_score):
        """Make prediction for a single loan application"""
        if not self.is_trained:
            raise ValueError("Model is not trained yet. Call train() first.")
        
        # Encode categorical variables
        employment_encoded = self.employment_encoder.transform([employment_type])[0]
        education_encoded = self.education_encoder.transform([education])[0]
        
        # Create feature array
        features = np.array([[
            monthly_income,
            monthly_expenses,
            loan_amount,
            tenure_months,
            employment_encoded,
            education_encoded,
            1 if has_existing_loans else 0,
            credit_score
        ]])
        
        # Make predictions
        approval_prob = self.approval_model.predict_proba(features)[0]
        approved = approval_prob[1] > 0.5
        
        risk_score = int(self.risk_model.predict(features)[0])
        risk_score = max(0, min(100, risk_score))  # Clamp to 0-100
        
        # Generate reason if rejected
        reason = None
        if not approved:
            reasons = []
            
            if monthly_income / loan_amount < 0.5:
                reasons.append('low income relative to loan amount')
            
            if monthly_expenses / monthly_income > 0.7:
                reasons.append('high monthly expenses')
            
            if credit_score < 500:
                reasons.append('low credit score')
            
            if employment_type == 'unemployed':
                reasons.append('unemployed status')
            
            if has_existing_loans:
                reasons.append('existing loans')
            
            reason = ', '.join(reasons) if reasons else 'High risk profile'
        
        return {
            'approved': bool(approved),
            'risk_score': risk_score,
            'confidence': float(approval_prob[1]),
            'reason': reason
        }
    
    def save_model(self, filepath):
        """Save trained model to file"""
        joblib.dump({
            'approval_model': self.approval_model,
            'risk_model': self.risk_model,
            'employment_encoder': self.employment_encoder,
            'education_encoder': self.education_encoder,
            'is_trained': self.is_trained
        }, filepath)
        print(f"Model saved to {filepath}")
    
    def load_model(self, filepath):
        """Load trained model from file"""
        data = joblib.load(filepath)
        self.approval_model = data['approval_model']
        self.risk_model = data['risk_model']
        self.employment_encoder = data['employment_encoder']
        self.education_encoder = data['education_encoder']
        self.is_trained = data['is_trained']
        print(f"Model loaded from {filepath}")


if __name__ == '__main__':
    # Train and save model
    predictor = LoanPredictor()
    predictor.train()
    predictor.save_model('loan_model.pkl')
    
    # Test prediction
    result = predictor.predict(
        monthly_income=25000,
        monthly_expenses=10000,
        loan_amount=10000,
        tenure_months=6,
        employment_type='salaried',
        education='graduate',
        has_existing_loans=False,
        credit_score=650
    )
    print(f"\nTest prediction: {result}")
